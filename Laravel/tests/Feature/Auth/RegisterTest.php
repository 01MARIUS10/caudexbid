<?php

namespace Tests\Feature\Auth;

use App\Domain\User\_UserAuth\Models\UserAuth;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

/**
 * Inscription sur le site (/inscription) : compte de grade G, parrain premium obligatoire, connexion immédiate.
 */
class RegisterTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    private function valid(array $overrides = []): array
    {
        return $overrides + [
            'identifiant' => 'chen',
            'email' => 'chen@example.test',
            'password' => 'secret-123',
            'password_confirmation' => 'secret-123',
            'nom' => 'Chen Wei',
            'telephone' => '+86 138 0000 0000',
            'adresse' => '1 rue des Cactus',
            'pays' => 'Chine',
            'nationalite' => 'china',
            'parrain_identifiant' => 'mika',
        ];
    }

    public function test_visitors_find_the_sign_up_page_from_home_and_login(): void
    {
        $this->get(route('site.home'))->assertOk()->assertSee('href="'.route('site.register').'"', false);
        $this->get(route('site.login'))->assertOk()->assertSee('href="'.route('site.register').'"', false);

        $this->get(route('site.register'))->assertOk()
            ->assertSee(__('register.title'))
            ->assertSee(__('profile.nationalities.madagascar'))
            ->assertSee('name="parrain_identifiant"', false);
    }

    public function test_a_visitor_registers_as_general_member_and_is_logged_in(): void
    {
        $sponsor = $this->member('P', 'mika');

        $this->post(route('site.register.store'), $this->valid())
            ->assertRedirect(route('site.home'))
            ->assertSessionHas('registered');

        $user = UserAuth::where('identifiant', 'chen')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('G', $user->gradeCode()->value);
        $this->assertSame($sponsor->id, $user->profile->parrain_id);
        $this->assertSame('china', $user->profile->nationalite->value);

        $this->get(route('site.home'))->assertSee(__('register.welcome_hint'));
    }

    public function test_the_sponsor_must_be_a_premium_member(): void
    {
        $this->member('M', 'mika');

        $this->from(route('site.register'))->post(route('site.register.store'), $this->valid())
            ->assertRedirect(route('site.register'))
            ->assertSessionHasErrors('business');

        $this->assertGuest();
        $this->assertDatabaseMissing('user_auths', ['identifiant' => 'chen']);
    }

    public function test_invalid_input_is_rejected_with_field_errors(): void
    {
        $this->member('P', 'mika');

        $this->from(route('site.register'))->post(route('site.register.store'), $this->valid([
            'password_confirmation' => 'other-password',
            'parrain_identifiant' => 'nobody',
            'telephone' => '',
        ]))->assertRedirect(route('site.register'))
            ->assertSessionHasErrors(['password', 'parrain_identifiant', 'telephone']);

        $this->assertGuest();
    }

    public function test_logged_in_members_cannot_open_the_sign_up_page(): void
    {
        $this->actingAs($this->member('G'))->get(route('site.register'))->assertRedirect();
    }
}
