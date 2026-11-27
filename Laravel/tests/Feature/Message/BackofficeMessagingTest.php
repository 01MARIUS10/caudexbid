<?php

namespace Tests\Feature\Message;

use App\Domain\Message\Models\Message;
use App\Domain\User\_UserAuth\Models\UserAuth;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

/** Messagerie du back office administrateur : liste, filtre, envoi à tout membre, « Marquer lu », accès réservé à A. */
class BackofficeMessagingTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    private function message(UserAuth $from, UserAuth $to, string $memo): Message
    {
        return Message::create(['expediteur_id' => $from->id, 'destinataire_id' => $to->id, 'memo' => $memo, 'type' => 'general', 'envoye_le' => now()]);
    }

    public function test_the_admin_sees_all_messages_and_can_filter_by_member(): void
    {
        $admin = $this->member('A');
        $general = $this->member('G', 'chen');
        $premium = $this->member('P', 'mika');
        $regular = $this->member('M', 'kenji');
        $this->message($general, $premium, 'Message de chen');
        $this->message($regular, $premium, 'Message de kenji');

        $this->actingAs($admin)->get(route('bo.messages.index'))->assertOk()
            ->assertSee('Message de chen')->assertSee('Message de kenji');
        $this->actingAs($admin)->get(route('bo.messages.index', ['membre' => $general->id]))->assertOk()
            ->assertSee('Message de chen')->assertDontSee('Message de kenji');
    }

    public function test_the_admin_can_write_to_any_member(): void
    {
        $admin = $this->member('A');
        $form = $this->actingAs($admin)->get(route('bo.messages.create'))->assertOk();

        foreach (['G', 'M', 'P'] as $grade) {
            $member = $this->member($grade);
            $this->actingAs($admin)->post(route('bo.messages.store'), ['destinataire_id' => $member->id, 'memo' => "Pour $grade"])
                ->assertRedirect(route('bo.messages.index'))->assertSessionHas('status');
        }
        $this->assertSame(3, Message::where('expediteur_id', $admin->id)->count());
    }

    public function test_only_the_recipient_can_mark_a_message_read(): void
    {
        $admin = $this->member('A');
        $premium = $this->member('P');
        $toAdmin = $this->message($premium, $admin, 'Pour l\'admin');
        $toOther = $this->message($admin, $premium, 'Pour le premium');

        $this->actingAs($admin)->from(route('bo.messages.index'))->patch(route('bo.messages.read', $toAdmin))->assertSessionHas('status');
        $this->assertNotNull($toAdmin->fresh()->lu_le);

        $this->actingAs($admin)->from(route('bo.messages.index'))->patch(route('bo.messages.read', $toOther))->assertSessionHasErrors('business');
        $this->assertNull($toOther->fresh()->lu_le);
    }

    public function test_the_back_office_messaging_is_reserved_to_the_admin(): void
    {
        foreach (['G', 'M', 'P'] as $grade) {
            $member = $this->member($grade);
            $this->actingAs($member)->get(route('bo.messages.index'))->assertForbidden();
            $this->actingAs($member)->post(route('bo.messages.store'), ['destinataire_id' => $member->id, 'memo' => 'x'])->assertForbidden();
        }
    }
}
