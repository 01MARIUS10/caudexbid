<?php

namespace Tests\Feature\Message;

use App\Domain\User\_UserAuth\Models\UserAuth;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

/**
 * Destinataires proposés (ListMessageRecipientsAction) : G et M → les membres premium ; P et A → tous les membres ;
 * jamais soi-même. Même liste dans le formulaire du site et dans GET /api/messages/recipients.
 */
class MessageRecipientsTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    /** @var array<string, UserAuth> */
    private array $m;

    protected function setUp(): void
    {
        parent::setUp();
        $this->m = [
            'g' => $this->member('G'), 'm' => $this->member('M'),
            'p1' => $this->member('P'), 'p2' => $this->member('P'), 'a' => $this->member('A'),
        ];
    }

    /** @return list<int> ids des destinataires proposés dans le formulaire */
    private function formOptions(UserAuth $user, string $query = ''): array
    {
        preg_match_all('/<option value="(\d+)"/', $this->actingAs($user)->get(route('site.messages.create').$query)->assertOk()->getContent(), $m);

        return array_map('intval', $m[1]);
    }

    private function apiRecipients(UserAuth $user): array
    {
        Sanctum::actingAs($user);

        return collect($this->getJson('/api/messages/recipients')->assertOk()->json('data'))->pluck('id')->all();
    }

    private function ids(string ...$keys): array
    {
        return collect($keys)->map(fn ($k) => $this->m[$k]->id)->sort()->values()->all();
    }

    public function test_general_and_regular_members_are_offered_premium_members_only(): void
    {
        foreach (['g', 'm'] as $who) {
            $this->assertEqualsCanonicalizing($this->ids('p1', 'p2'), $this->formOptions($this->m[$who]), "formulaire ($who)");
            $this->assertEqualsCanonicalizing($this->ids('p1', 'p2'), $this->apiRecipients($this->m[$who]), "API ($who)");
        }
    }

    public function test_premium_and_admin_are_offered_everyone_but_themselves(): void
    {
        $this->assertEqualsCanonicalizing($this->ids('g', 'm', 'p2', 'a'), $this->formOptions($this->m['p1']));
        $this->assertEqualsCanonicalizing($this->ids('g', 'm', 'p2', 'a'), $this->apiRecipients($this->m['p1']));
        $this->assertEqualsCanonicalizing($this->ids('g', 'm', 'p1', 'p2'), $this->formOptions($this->m['a']));
        $this->assertEqualsCanonicalizing($this->ids('g', 'm', 'p1', 'p2'), $this->apiRecipients($this->m['a']));
    }

    public function test_the_form_reminds_the_rule(): void
    {
        $this->actingAs($this->m['g'])->get(route('site.messages.create'))->assertSee(__('message.hint_premium_only'));
        $this->actingAs($this->m['p1'])->get(route('site.messages.create'))->assertSee(__('message.hint_anyone'));
    }

    public function test_an_allowed_recipient_is_preselected_and_a_forbidden_one_is_ignored(): void
    {
        $g = $this->m['g'];

        $this->actingAs($g)->get(route('site.messages.create', ['a' => $this->m['p1']->id]))
            ->assertSee('value="'.$this->m['p1']->id.'" selected', false);

        $html = $this->actingAs($g)->get(route('site.messages.create', ['a' => $this->m['m']->id]))->getContent();
        $this->assertStringNotContainsString('" selected>', explode('<select id="type"', $html)[0], 'aucun destinataire présélectionné');
    }

    public function test_only_a_general_member_chooses_the_subject(): void
    {
        $general = $this->actingAs($this->m['g'])->get(route('site.messages.create', ['type' => 'regular_member_request']))->getContent();
        $this->assertStringContainsString('<select id="type"', $general);
        $this->assertMatchesRegularExpression('/value="regular_member_request" selected/', $general);

        // M : pas de choix d'objet, et le paramètre « type » est ignoré (message ordinaire).
        $regular = $this->actingAs($this->m['m'])->get(route('site.messages.create', ['type' => 'regular_member_request']))->getContent();
        $this->assertStringNotContainsString('<select id="type"', $regular);
        $this->assertStringContainsString('<input type="hidden" name="type" value="general">', $regular);
    }

    public function test_the_premium_list_links_open_the_form_with_that_premium(): void
    {
        $p1 = $this->m['p1']->id;

        // Membre général : demande de statut présélectionnée (« & » échappé dans le HTML).
        $this->actingAs($this->m['g'])->get(route('site.home'))
            ->assertSee('href="'.e(route('site.messages.create', ['a' => $p1, 'type' => 'regular_member_request'])).'"', false);

        // Membre régulier : simple message.
        $this->actingAs($this->m['m'])->get(route('site.home'))
            ->assertSee('href="'.route('site.messages.create', ['a' => $p1]).'"', false);
    }

    public function test_without_any_premium_a_general_member_has_nobody_to_write_to(): void
    {
        UserAuth::whereIn('id', [$this->m['p1']->id, $this->m['p2']->id])->each(fn (UserAuth $u) => $u->delete());

        $this->actingAs($this->m['g'])->get(route('site.messages.create'))
            ->assertOk()->assertSee(__('message.no_recipient'))->assertDontSee('action="'.route('site.messages.store').'"', false);
    }
}
