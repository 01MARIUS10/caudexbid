<?php

namespace Tests\Feature\Message;

use App\Domain\Message\Models\Message;
use App\Domain\Product\Actions\NotifyAward\NotifyAwardAction;
use App\Domain\Product\Actions\NotifyAward\NotifyAwardInput;
use App\Domain\Product\Models\Enums\ProductStatus;
use App\Domain\Product\Models\Product;
use App\Domain\Product\Models\ProductAuctionSession;
use App\Domain\Product\Models\ProductOwner;
use App\Domain\User\_UserAuth\Models\UserAuth;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

/**
 * Ce que la messagerie alimente :
 * - la liste des demandeurs du premium (GET /api/grade-changes/candidates) ;
 * - la notification d'adjudication envoyée par le système à l'adjudicataire et à son parrain.
 */
class MessageConsequencesTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    public function test_a_status_request_puts_the_general_member_in_the_premium_candidates(): void
    {
        $premium = $this->member('P');
        $otherPremium = $this->member('P');
        $requester = $this->member('G', 'demandeur');
        $chatty = $this->member('G', 'bavard');        // simple message : pas une demande
        $filleul = $this->member('M', 'filleul', $premium);

        $this->actingAs($requester)->post(route('site.messages.store'), ['destinataire_id' => $premium->id, 'memo' => 'Statut ?', 'type' => 'regular_member_request']);
        $this->actingAs($chatty)->post(route('site.messages.store'), ['destinataire_id' => $premium->id, 'memo' => 'Bonjour']);

        Sanctum::actingAs($premium);
        $candidates = collect($this->getJson('/api/grade-changes/candidates')->assertOk()->json('data'))->pluck('identifiant')->sort()->values()->all();
        $this->assertSame(['demandeur', 'filleul'], $candidates);

        // Un autre premium ne voit pas la demande.
        Sanctum::actingAs($otherPremium);
        $this->assertSame([], $this->getJson('/api/grade-changes/candidates')->assertOk()->json('data'));
    }

    /** Lot adjugé à $winner (session, propriétaire et lot minimaux). */
    private function awardedLot(UserAuth $winner): Product
    {
        $session = ProductAuctionSession::create(['titre' => 'Session test', 'debut_le' => now()->subDays(4), 'cloture_le' => now()->subHour(), 'statut' => 'closed']);

        return Product::create([
            'session_enchere_id' => $session->id,
            'proprietaire_id' => ProductOwner::create(['nom' => 'Pépinière'])->id,
            'numero_lot' => '2612-99',
            'nom' => 'Pachypodium test',
            'prix_depart' => 100, 'pas_enchere' => 10, 'prix_actuel' => 250,
            'auteur_prix_actuel_id' => $winner->id,
            'debut_enchere_le' => $session->debut_le, 'cloture_prevue_le' => $session->cloture_le, 'cloture_effective_le' => $session->cloture_le,
            'statut' => ProductStatus::Awarded,
        ]);
    }

    public function test_the_winner_and_their_sponsor_are_notified_by_the_system(): void
    {
        $admin = $this->member('A', 'systeme');
        config(['caudexbid.system_sender_identifiant' => 'systeme']);
        $sponsor = $this->member('P');
        $winner = $this->member('M', 'gagnant', $sponsor);

        app(NotifyAwardAction::class)->execute(new NotifyAwardInput($this->awardedLot($winner)->id));

        $toWinner = Message::where('destinataire_id', $winner->id)->sole();
        $this->assertSame($admin->id, $toWinner->expediteur_id);
        $this->assertStringContainsString('2612-99', $toWinner->memo);

        $toSponsor = Message::where('destinataire_id', $sponsor->id)->sole();
        $this->assertStringContainsString('gagnant', $toSponsor->memo);
        $this->assertSame(2, Message::count());

        // Lisible dans « Messages reçus » ; le gagnant (M) ne peut pas répondre à l'administrateur.
        $this->actingAs($winner)->get(route('site.messages.inbox'))->assertSee('2612-99');
        $this->actingAs($winner)->get(route('site.messages.show', $toWinner))->assertOk()->assertDontSee(__('message.reply'));
    }

    public function test_a_winner_without_sponsor_is_the_only_one_notified(): void
    {
        $this->member('A', 'systeme');
        config(['caudexbid.system_sender_identifiant' => 'systeme']);
        $winner = $this->member('M');

        app(NotifyAwardAction::class)->execute(new NotifyAwardInput($this->awardedLot($winner)->id));

        $this->assertSame([$winner->id], Message::pluck('destinataire_id')->all());
    }
}
