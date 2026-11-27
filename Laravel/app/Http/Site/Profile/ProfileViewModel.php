<?php

namespace App\Http\Site\Profile;

use App\_Shared\ViewModels\ViewModel;
use App\Domain\User\_UserProfil\Models\Enums\Nationality;

/**
 * Écran « Modification des informations personnelles » : compte (lecture seule) et champs modifiables,
 * avec la liste des nationalités traduite.
 *
 * @mixin \App\Domain\User\_UserAuth\Models\UserAuth (profile.parrain chargé)
 */
class ProfileViewModel extends ViewModel
{
    protected function present(): array
    {
        $profile = $this->profile;
        $grade = $this->gradeCode()->value;

        return [
            'identifiant' => $this->identifiant,
            'email' => $this->email,
            'grade' => $grade,
            'grade_texte' => __('member.grades.'.$grade),
            'parrain' => $profile?->parrain?->identifiant,
            'nom' => $profile?->nom,
            'telephone' => $profile?->telephone,
            'adresse' => $profile?->adresse,
            'pays' => $profile?->pays,
            'nationalite' => $profile?->nationalite?->value ?? Nationality::Other->value,
            'nationalites' => array_map(
                fn (Nationality $n) => ['value' => $n->value, 'label' => __('profile.nationalities.'.$n->value)],
                Nationality::cases(),
            ),
        ];
    }
}
