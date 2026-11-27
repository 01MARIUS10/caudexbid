<?php

namespace App\Http\_Shared;

use App\_Shared\ViewModels\ViewModel;

/** @mixin \App\Domain\User\_UserGrad\Models\Grade */
class GradeViewModel extends ViewModel
{
    protected function present(): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'nom' => $this->nom,
            'niveau' => $this->niveau,
            'peut_encherir' => $this->peut_encherir,
            'peut_changer_grade' => $this->peut_changer_grade,
        ];
    }
}
