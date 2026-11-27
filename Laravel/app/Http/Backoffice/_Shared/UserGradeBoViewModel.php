<?php

namespace App\Http\Backoffice\_Shared;

use App\_Shared\ViewModels\ViewModel;

/** Ligne de l'historique des grades d'un membre. @mixin \App\Domain\User\_UserGrad\Models\UserGrade */
class UserGradeBoViewModel extends ViewModel
{
    protected function present(): array
    {
        return [
            'grade_code' => $this->grade->code,
            'grade_nom' => $this->grade->nom,
            'edited_by' => $this->editedBy?->identifiant,
            'created_at' => $this->created_at,
        ];
    }
}
