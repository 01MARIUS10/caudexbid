<?php

namespace Tests\Feature\Backoffice;

use App\Domain\Product\Models\Enums\ProductStatus;
use App\Domain\Product\Models\Product;
use App\Domain\Product\Models\ProductAuctionSession;
use App\Domain\Product\Models\ProductOwner;
use App\Domain\User\_UserAuth\Models\UserAuth;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

/**
 * « Modifier le créneau » d'une session (admin, /backoffice/sessions) : début et clôture.
 * Début modifiable tant que la session n'a pas commencé ; clôture dans le futur et après le début ;
 * les lots encore en vente suivent, les lots clos ne bougent pas.
 */
class SessionScheduleTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    private function auctionSession(CarbonInterface $debut, CarbonInterface $cloture, string $statut): ProductAuctionSession
    {
        return ProductAuctionSession::create(['titre' => 'Session 2026-12', 'debut_le' => $debut, 'cloture_le' => $cloture, 'statut' => $statut]);
    }

    private function lot(ProductAuctionSession $session, string $numero, ProductStatus $statut = ProductStatus::Active): Product
    {
        return Product::create([
            'session_enchere_id' => $session->id, 'proprietaire_id' => ProductOwner::create(['nom' => 'Pépinière'])->id,
            'numero_lot' => $numero, 'nom' => 'Pachypodium', 'prix_depart' => 100, 'pas_enchere' => 10,
            'debut_enchere_le' => $session->debut_le, 'cloture_prevue_le' => $session->cloture_le, 'cloture_effective_le' => $session->cloture_le,
            'statut' => $statut,
        ]);
    }

    private function schedule(UserAuth $admin, ProductAuctionSession $session, CarbonInterface $debut, CarbonInterface $cloture): TestResponse
    {
        $kst = fn ($d) => $d->copy()->tz(config('caudexbid.display_timezone'))->format('Y-m-d\TH:i');

        return $this->actingAs($admin)->from(route('bo.sessions.index'))
            ->patch(route('bo.sessions.schedule', $session), ['nouveau_debut_le' => $kst($debut), 'nouvelle_cloture_le' => $kst($cloture)]);
    }

    public function test_the_list_offers_to_edit_the_schedule_and_flags_an_impossible_one(): void
    {
        $admin = $this->member('A');
        // Cas de la session 2026-12 en production : clôture avant le début.
        $this->auctionSession(now()->addDays(12), now()->addDay(), 'scheduled');

        $this->actingAs($admin)->get(route('bo.sessions.index'))->assertOk()
            ->assertSee('Modifier le créneau')->assertDontSee('Modifier la clôture')
            ->assertSee('name="nouveau_debut_le"', false)->assertSee('name="nouvelle_cloture_le"', false)
            ->assertSee('Avant le début : aucune enchère possible');
    }

    public function test_moving_start_and_end_of_a_scheduled_session_moves_its_lots_on_sale(): void
    {
        $admin = $this->member('A');
        $session = $this->auctionSession(now()->addDays(12), now()->addDay(), 'scheduled');
        $onSale = $this->lot($session, '2612-01');
        $draft = $this->lot($session, '2612-02', ProductStatus::Draft);
        $sold = $this->lot($session, '2612-03', ProductStatus::Sold);
        $debut = now()->addDays(3)->startOfMinute();
        $cloture = now()->addDays(7)->startOfMinute();

        $this->schedule($admin, $session, $debut, $cloture)->assertSessionHasNoErrors()->assertSessionHas('status');

        $session->refresh();
        $this->assertTrue($session->debut_le->equalTo($debut));
        $this->assertTrue($session->cloture_le->equalTo($cloture));
        $this->assertSame('scheduled', $session->statut->value);
        foreach ([$onSale, $draft] as $lot) {
            $lot->refresh();
            $this->assertTrue($lot->debut_enchere_le->equalTo($debut));
            $this->assertTrue($lot->cloture_effective_le->equalTo($cloture));
        }
        $this->assertTrue($sold->fresh()->cloture_effective_le->equalTo($sold->cloture_effective_le));
    }

    public function test_a_start_set_to_now_opens_the_session_and_bidding(): void
    {
        $admin = $this->member('A');
        $session = $this->auctionSession(now()->addDays(12), now()->addDay(), 'scheduled');
        $lot = $this->lot($session, '2612-01');

        $this->schedule($admin, $session, now()->subMinute(), now()->addDays(4))->assertSessionHasNoErrors();

        $this->assertSame('open', $session->fresh()->statut->value);
        $this->assertTrue($lot->fresh()->isOpenForBids());
    }

    public function test_impossible_schedules_are_refused(): void
    {
        $admin = $this->member('A');
        $session = $this->auctionSession(now()->addDays(10), now()->addDays(14), 'scheduled');

        // Clôture avant le début, puis clôture dans le passé.
        $this->schedule($admin, $session, now()->addDays(10), now()->addDays(2))->assertSessionHasErrors('cloture_le');
        $this->schedule($admin, $session, now()->subDays(3), now()->subHour())->assertSessionHasErrors('business');

        $this->assertTrue($session->fresh()->cloture_le->equalTo($session->cloture_le));
        $this->assertTrue($session->fresh()->debut_le->equalTo($session->debut_le));
    }

    public function test_once_started_only_the_closing_can_change(): void
    {
        $admin = $this->member('A');
        $debut = now()->subDay()->startOfMinute();
        $session = $this->auctionSession($debut, now()->addDays(3), 'open');

        $this->actingAs($admin)->get(route('bo.sessions.index'))->assertSee('seule la clôture peut encore changer');

        $this->schedule($admin, $session, now()->addDay(), now()->addDays(5))->assertSessionHasErrors('business');
        $this->schedule($admin, $session, $debut, now()->addDays(5)->startOfMinute())->assertSessionHasNoErrors();
        $this->assertTrue($session->fresh()->cloture_le->equalTo(now()->addDays(5)->startOfMinute()));
        $this->assertSame('open', $session->fresh()->statut->value);
    }

    public function test_closed_sessions_cannot_be_rescheduled_and_only_the_admin_can(): void
    {
        $admin = $this->member('A');
        $closed = $this->auctionSession(now()->subDays(6), now()->subDays(2), 'closed');
        $this->schedule($admin, $closed, now()->addDay(), now()->addDays(4))->assertSessionHasErrors('business');

        $scheduled = $this->auctionSession(now()->addDays(10), now()->addDays(14), 'scheduled');
        foreach (['G', 'M', 'P'] as $grade) {
            $this->schedule($this->member($grade), $scheduled, now()->addDay(), now()->addDays(4))->assertForbidden();
        }
    }
}
