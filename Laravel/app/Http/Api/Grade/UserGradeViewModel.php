<?php

namespace App\Http\Api\Grade;

use App\Http\_Shared\GradeViewModel;
use App\_Shared\ViewModels\ViewModel;

/** @mixin \App\Domain\User\_UserGrad\Models\UserGrade */
class UserGradeViewModel extends ViewModel
{
    protected function present(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'grade' => $this->whenLoaded('grade', fn () => new GradeViewModel($this->grade)),
            'edited_by' => $this->editedBy?->identifiant,
            'created_at' => $this->created_at,
        ];
    }
}
