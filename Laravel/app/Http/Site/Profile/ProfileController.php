<?php

namespace App\Http\Site\Profile;

use App\Domain\User\_UserAuth\Models\UserAuth;
use App\Domain\User\_UserProfil\Actions\UpdateProfil\UpdateProfilAction;
use App\Domain\User\_UserProfil\Actions\UpdateProfil\UpdateProfilInput;
use App\Http\Controllers\Controller;
use App\Http\Site\_Shared\MemberShell;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * « Modification des informations personnelles » du membre connecté (tous grades) : nom, téléphone, adresse, pays,
 * nationalité. Identifiant, e-mail, grade et parrain sont affichés sans être modifiables ici.
 */
class ProfileController extends Controller
{
    public function edit(Request $request, MemberShell $shell): View
    {
        /** @var UserAuth $user */
        $user = $request->user();

        return view('profile::edit', [
            ...$shell->data($user),
            'profile' => (new ProfileViewModel($user->load('profile.parrain')))->toArray(),
        ]);
    }

    public function update(Request $request, UpdateProfilAction $action): RedirectResponse
    {
        $action->execute(UpdateProfilInput::fromArray(
            $request->only('nom', 'telephone', 'adresse', 'pays', 'nationalite'),
            $request->user()->id,
        ));

        return redirect()->route('site.profile.edit')->with('success', __('profile.saved'));
    }
}
