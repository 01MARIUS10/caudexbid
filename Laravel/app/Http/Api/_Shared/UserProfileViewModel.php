<?php

namespace App\Http\Api\_Shared;

use App\_Shared\ViewModels\ViewModel;

/** @mixin \App\Domain\User\_UserProfil\Models\UserProfile */
class UserProfileViewModel extends ViewModel
{
    protected function present(): array
    {
        return [
            'nom' => $this->nom,
            'telephone' => $this->telephone,
            'adresse' => $this->adresse,
            'pays' => $this->pays,
            'nationalite' => $this->nationalite?->value,
            'parrain' => $this->parrain?->identifiant,
        ];
    }
}
