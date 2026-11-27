<?php

namespace App\Http\Backoffice\Admin\Member\Member;

use App\_Shared\ViewModels\ViewModel;

/** Filleul d'un membre premium (profil + identifiant du membre). @mixin \App\Domain\User\_UserProfil\Models\UserProfile */
class SponsoredMemberBoViewModel extends ViewModel
{
    protected function present(): array
    {
        return [
            'id' => $this->membre_id,
            'identifiant' => $this->membre?->identifiant,
        ];
    }
}
