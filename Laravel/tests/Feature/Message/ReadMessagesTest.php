<?php

namespace Tests\Feature\Message;

use App\Domain\Message\Actions\CountUnreadMessages\CountUnreadMessagesAction;
use App\Domain\Message\Actions\CountUnreadMessages\CountUnreadMessagesInput;
use App\Domain\Message\Models\Message;
use App\Domain\User\_UserAuth\Models\UserAuth;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

/**
 * Messages reçus / envoyés, lecture (marque lu), accès réservé à l'expéditeur et au destinataire, « Répondre »,
 * nombre de non lus ; mêmes règles dans l'API (inbox, outbox, read).
 */
class ReadMessagesTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    private function message(UserAuth $from, UserAuth $to, string $memo = 'Bonjour', string $type = 'general'): Message
    {
        return Message::create(['expediteur_id' => $from->id, 'destinataire_id' => $to->id, 'memo' => $memo, 'type' => $type, 'envoye_le' => now()]);
    }

    private function unread(UserAuth $user): int
    {
        return app(CountUnreadMessagesAction::class)->execute(new CountUnreadMessagesInput($user->id))->count;
    }

    public function test_inbox_shows_received_messages_and_outbox_shows_sent_ones(): void
    {
        $general = $this->member('G', 'chen');
        $premium = $this->member('P', 'mika');
        $this->message($general, $premium, 'Message de chen');
        $this->message($premium, $general, 'Réponse de mika');

        $this->actingAs($premium)->get(route('site.messages.inbox'))->assertOk()
            ->assertSee('Message de chen')->assertSee('chen')->assertDontSee('Réponse de mika');
        $this->actingAs($premium)->get(route('site.messages.outbox'))->assertOk()
            ->assertSee('Réponse de mika')->assertDontSee('Message de chen');
    }

    public function test_empty_boxes_say_so(): void
    {
        $member = $this->member('M');

        $this->actingAs($member)->get(route('site.messages.inbox'))->assertSee(__('message.empty_inbox'));
        $this->actingAs($member)->get(route('site.messages.outbox'))->assertSee(__('message.empty_outbox'));
    }

    public function test_opening_a_received_message_marks_it_read_but_not_when_the_sender_opens_it(): void
    {
        $general = $this->member('G');
        $premium = $this->member('P');
        $message = $this->message($general, $premium, "Ligne 1\nLigne 2");

        $this->actingAs($general)->get(route('site.messages.show', $message))->assertOk()->assertSee(__('message.not_read'));
        $this->assertNull($message->fresh()->lu_le);

        $this->actingAs($premium)->get(route('site.messages.show', $message))->assertOk()->assertSee("Ligne 1\nLigne 2");
        $this->assertNotNull($message->fresh()->lu_le);
    }

    public function test_a_message_is_private_to_its_sender_and_recipient(): void
    {
        $message = $this->message($this->member('G'), $this->member('P'));

        $this->actingAs($this->member('A'))->get(route('site.messages.show', $message))->assertNotFound();
        $this->actingAs($this->member('P'))->get(route('site.messages.show', $message))->assertNotFound();
        $this->actingAs($this->member('P'))->get(route('site.messages.show', 999999))->assertNotFound();
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        foreach (['site.messages.inbox', 'site.messages.outbox', 'site.messages.create'] as $route) {
            $this->get(route($route))->assertRedirect(route('site.login'));
        }
        $this->post(route('site.messages.store'), ['memo' => 'x'])->assertRedirect(route('site.login'));
    }

    public function test_reply_is_offered_only_when_allowed_to_write_back(): void
    {
        $general = $this->member('G');
        $regular = $this->member('M');
        $premium = $this->member('P');
        $admin = $this->member('A');
        $replyTo = fn (UserAuth $u) => route('site.messages.create', ['a' => $u->id]);

        // P lit le message d'un G : peut répondre (P écrit à tous).
        $this->actingAs($premium)->get(route('site.messages.show', $this->message($general, $premium)))->assertSee($replyTo($general), false);
        // M lit le message d'un P : peut répondre (destinataire premium).
        $this->actingAs($regular)->get(route('site.messages.show', $this->message($premium, $regular)))->assertSee($replyTo($premium), false);
        // G lit une notification de l'administrateur : ne peut pas répondre.
        $this->actingAs($general)->get(route('site.messages.show', $this->message($admin, $general)))
            ->assertDontSee($replyTo($admin), false)->assertDontSee(__('message.reply'));
        // Pas de « Répondre » sur un message envoyé.
        $this->actingAs($premium)->get(route('site.messages.show', $this->message($premium, $general)))->assertDontSee(__('message.reply'));
    }

    public function test_unread_count_is_shown_in_the_menu_and_decreases_when_reading(): void
    {
        $general = $this->member('G');
        $premium = $this->member('P');
        $first = $this->message($general, $premium);
        $this->message($general, $premium);
        $this->message($premium, $general); // envoyé par le premium : ne compte pas pour lui

        $this->assertSame(2, $this->unread($premium));
        $badge = fn () => preg_match('#rounded-full bg-brand-600 px-1\.5[^>]*>\s*(\d+)\s*<#', $this->actingAs($premium)->get(route('site.messages.inbox'))->getContent(), $m) ? (int) $m[1] : 0;
        $this->assertSame(2, $badge());

        $this->actingAs($premium)->get(route('site.messages.show', $first));
        $this->assertSame(1, $this->unread($premium));
        $this->assertSame(1, $badge());
    }

    public function test_boxes_are_paginated_by_twenty(): void
    {
        $general = $this->member('G');
        $premium = $this->member('P');
        for ($i = 1; $i <= 21; $i++) {
            $this->message($general, $premium, "Message $i");
        }

        $this->actingAs($premium)->get(route('site.messages.inbox'))->assertSee('page=2', false);
        $this->actingAs($premium)->get(route('site.messages.inbox', ['page' => 2]))->assertOk()->assertSee('Message ');
    }

    public function test_api_inbox_outbox_and_mark_read(): void
    {
        $general = $this->member('G', 'chen');
        $premium = $this->member('P', 'mika');
        $message = $this->message($general, $premium, 'Bonjour mika');

        Sanctum::actingAs($premium);
        $this->getJson('/api/messages/inbox')->assertOk()
            ->assertJsonPath('data.0.memo', 'Bonjour mika')->assertJsonPath('data.0.expediteur', 'chen')->assertJsonPath('data.0.lu_le', null);
        $this->getJson('/api/messages/outbox')->assertOk()->assertJsonCount(0, 'data');

        // Seul le destinataire marque lu.
        Sanctum::actingAs($general);
        $this->patchJson("/api/messages/{$message->id}/read")->assertForbidden();
        $this->assertNull($message->fresh()->lu_le);

        Sanctum::actingAs($premium);
        $this->patchJson("/api/messages/{$message->id}/read")->assertOk();
        $this->assertNotNull($message->fresh()->lu_le);
    }
}
