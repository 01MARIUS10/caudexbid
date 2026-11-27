<?php

namespace Tests\Feature\Profile;

use App\Domain\User\_UserProfil\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

/**
 * « Modification des informations personnelles » (/profil) : ouverte depuis la carte du membre du menu,
 * accessible à tous les grades ; nom, téléphone, adresse, pays, nationalité modifiables ; le reste en lecture seule.
 */
class ProfileTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    private function valid(array $overrides = []): array
    {
        return $overrides + ['nom' => 'Chen Wei', 'telephone' => '+82 10 1234 5678', 'adresse' => "12 rue des Cactus\nSéoul", 'pays' => 'Corée', 'nationalite' => 'china'];
    }

    public function test_the_member_card_opens_the_profile_and_the_menu_entry_is_gone(): void
    {
        $html = $this->actingAs($this->member('M'))->get(route('site.home'))->assertOk()->getContent();

        $this->assertStringContainsString('href="'.route('site.profile.edit').'"', $html);
        $this->assertStringNotContainsString(__('member.nav.profile'), $html);
    }

    public function test_every_grade_sees_their_account_and_current_information(): void
    {
        $sponsor = $this->member('P', 'mika');
        foreach (['G', 'M', 'P', 'A'] as $grade) {
            $member = $this->member($grade, null, $sponsor);
            UserProfile::where('membre_id', $member->id)->update(['telephone' => "tel-$grade"]);

            $this->actingAs($member)->get(route('site.profile.edit'))->assertOk()
                ->assertSee($member->identifiant)->assertSee($member->email)
                ->assertSee(__('member.grades.'.$grade))->assertSee('mika')
                ->assertSee('value="tel-'.$grade.'"', false)
                ->assertSee('aria-current="page"', false);
        }
    }

    public function test_a_member_updates_their_personal_information(): void
    {
        $member = $this->member('G');

        $this->actingAs($member)->put(route('site.profile.update'), $this->valid())
            ->assertRedirect(route('site.profile.edit'))->assertSessionHas('success', __('profile.saved'));

        $this->assertDatabaseHas('user_profiles', ['membre_id' => $member->id, 'nom' => 'Chen Wei', 'telephone' => '+82 10 1234 5678', 'pays' => 'Corée', 'nationalite' => 'china']);
        $this->actingAs($member)->get(route('site.profile.edit'))->assertSee(__('profile.saved'))->assertSee('value="china" selected', false);
    }

    public function test_the_sponsor_and_account_fields_cannot_be_changed_from_the_profile(): void
    {
        $sponsor = $this->member('P');
        $member = $this->member('M', 'kenji', $sponsor);

        $this->actingAs($member)->put(route('site.profile.update'), $this->valid([
            'parrain_id' => $member->id, 'membre_id' => $sponsor->id, 'identifiant' => 'pirate', 'email' => 'x@y.z',
        ]))->assertSessionHasNoErrors();

        $this->assertSame($sponsor->id, UserProfile::where('membre_id', $member->id)->value('parrain_id'));
        $this->assertSame('kenji', $member->fresh()->identifiant);
        $this->assertSame('P_1', UserProfile::where('membre_id', $sponsor->id)->value('nom')); // le profil du parrain n'est pas touché
    }

    public function test_the_form_is_validated(): void
    {
        $member = $this->member('M');
        UserProfile::where('membre_id', $member->id)->update(['telephone' => 'avant']);
        $send = fn (array $data) => $this->actingAs($member)->from(route('site.profile.edit'))->put(route('site.profile.update'), $data);

        $send($this->valid(['telephone' => '']))->assertRedirect(route('site.profile.edit'))->assertSessionHasErrors('telephone');
        $send($this->valid(['adresse' => '']))->assertSessionHasErrors('adresse');
        $send($this->valid(['nationalite' => 'france']))->assertSessionHasErrors('nationalite');
        $send($this->valid(['nom' => str_repeat('a', 101)]))->assertSessionHasErrors('nom');
        $this->assertSame('avant', UserProfile::where('membre_id', $member->id)->value('telephone'));

        // Nom et pays facultatifs.
        $send($this->valid(['nom' => '', 'pays' => '']))->assertSessionHasNoErrors();
        $this->assertNull(UserProfile::where('membre_id', $member->id)->value('nom'));
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get(route('site.profile.edit'))->assertRedirect(route('site.login'));
        $this->put(route('site.profile.update'), $this->valid())->assertRedirect(route('site.login'));
    }
}
