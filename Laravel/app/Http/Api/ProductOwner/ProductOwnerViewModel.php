<?php

namespace App\Http\Api\ProductOwner;

use App\_Shared\ViewModels\ViewModel;

/** @mixin \App\Domain\Product\Models\ProductOwner */
class ProductOwnerViewModel extends ViewModel
{
    protected function present(): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'pays' => $this->pays,
            'email' => $this->email,
        ];
    }
}
