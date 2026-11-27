<?php

namespace Tests\Feature\Message;

use App\Domain\Message\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

/**
 * Qui écrit à qui : G et M n'écrivent qu'aux membres premium ; P et A écrivent à tous les membres ; jamais à soi-même.
 * Règle : UserAuth::canMessage(), appliquée par SendMessageValidation (site, API, back office).
 */
class SendMessageRulesTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    /** @return array<string, array{string, string, bool}> expéditeur, destinataire, autorisé */
    public static function senderRecipientMatrix(): array
    {
        $cases = [];
        foreach (['G', 'M', 'P', 'A'] as $from) {
            foreach (['G', 'M', 'P', 'A'] as $to) {
                $cases["$from → $to"] = [$from, $to, in_array($from, ['P', 'A'], true) || $to === 'P'];
            }
        }

        return $cases;
    }

    #[DataProvider('senderRecipientMatrix')]
    public function test_who_can_write_to_whom_on_the_site(string $from, string $to, bool $allowed): void
    {
        $sender = $this->member($from);
        $recipient = $this->member($to);

        $response = $this->actingAs($sender)->from(route('site.messages.create'))
            ->post(route('site.messages.store'), ['destinataire_id' => $recipient->id, 'memo' => 'Bonjour']);

        if ($allowed) {
            $response->assertRedirect(route('site.messages.outbox'))->assertSessionHas('success');
            $this->assertDatabaseHas('messages', ['expediteur_id' => $sender->id, 'destinataire_id' => $recipient->id, 'memo' => 'Bonjour', 'type' => 'general']);
        } else {
            $response->assertRedirect(route('site.messages.create'))->assertSessionHasErrors('business');
            $this->assertSame(0, Message::count());
        }
    }

    #[DataProvider('senderRecipientMatrix')]
    public function test_who_can_write_to_whom_through_the_api(string $from, string $to, bool $allowed): void
    {
        $sender = $this->member($from);
        $recipient = $this->member($to);
        Sanctum::actingAs($sender);

        $response = $this->postJson('/api/messages', ['destinataire_id' => $recipient->id, 'memo' => 'Bonjour']);

        if ($allowed) {
            $response->assertCreated()->assertJsonPath('data.destinataire', $recipient->identifiant);
        } else {
            $response->assertForbidden();
            $this->assertSame(0, Message::count());
        }
    }

    public function test_nobody_can_write_to_themselves(): void
    {
        $premium = $this->member('P');

        $this->actingAs($premium)->from(route('site.messages.create'))
            ->post(route('site.messages.store'), ['destinataire_id' => $premium->id, 'memo' => 'Moi'])
            ->assertSessionHasErrors('destinataire_id');

        $this->assertSame(0, Message::count());
    }

    public function test_the_form_is_validated(): void
    {
        $general = $this->member('G');
        $premium = $this->member('P');
        $send = fn (array $data) => $this->actingAs($general)->from(route('site.messages.create'))->post(route('site.messages.store'), $data);

        $send(['destinataire_id' => $premium->id, 'memo' => ''])->assertSessionHasErrors('memo');
        $send(['destinataire_id' => $premium->id, 'memo' => str_repeat('a', 5001)])->assertSessionHasErrors('memo');
        $send(['destinataire_id' => 999999, 'memo' => 'Bonjour'])->assertSessionHasErrors('destinataire_id');
        $send(['memo' => 'Bonjour'])->assertSessionHasErrors('destinataire_id');
        $send(['destinataire_id' => $premium->id, 'memo' => 'x', 'type' => 'inconnu'])->assertSessionHasErrors('type');
        $this->assertSame(0, Message::count());

        $send(['destinataire_id' => $premium->id, 'memo' => str_repeat('a', 5000)])->assertSessionHasNoErrors();
        $this->assertSame(1, Message::count());
    }

    public function test_the_api_returns_validation_errors_as_json(): void
    {
        Sanctum::actingAs($this->member('G'));

        $this->postJson('/api/messages', ['destinataire_id' => $this->member('P')->id])
            ->assertUnprocessable()->assertJsonValidationErrors('memo');
    }

    public function test_only_a_general_member_can_ask_a_premium_for_regular_status(): void
    {
        $general = $this->member('G');
        $regular = $this->member('M');
        $premium = $this->member('P');
        $request = ['memo' => 'Je souhaite devenir membre régulier', 'type' => 'regular_member_request'];
        $send = fn ($from, $to) => $this->actingAs($from)->from(route('site.messages.create'))
            ->post(route('site.messages.store'), $request + ['destinataire_id' => $to->id]);

        $send($general, $premium)->assertRedirect(route('site.messages.outbox'));
        $this->assertDatabaseHas('messages', ['expediteur_id' => $general->id, 'destinataire_id' => $premium->id, 'type' => 'regular_member_request']);

        // M → P : message autorisé, mais pas la demande de statut.
        $send($regular, $premium)->assertSessionHasErrors('business');
        // P → G : message autorisé, mais une demande doit être adressée à un premium.
        $send($premium, $general)->assertSessionHasErrors('business');

        $this->assertSame(1, Message::where('type', 'regular_member_request')->count());
    }

    public function test_a_general_member_can_send_a_registration_message_to_a_premium(): void
    {
        $general = $this->member('G');
        $premium = $this->member('P');

        $this->actingAs($general)->post(route('site.messages.store'), ['destinataire_id' => $premium->id, 'memo' => 'Mes coordonnées', 'type' => 'registration'])
            ->assertRedirect(route('site.messages.outbox'));

        $this->assertDatabaseHas('messages', ['expediteur_id' => $general->id, 'type' => 'registration']);
    }
}
