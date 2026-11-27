<?php

namespace App\Http\Backoffice\Admin\LotAndPlant;

use App\_Shared\ViewModels\ViewModel;

/** @mixin \App\Domain\Product\Models\ProductOwner */
class ProductOwnerBoViewModel extends ViewModel
{
    protected function present(): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'pays' => $this->pays,
            'email' => $this->email,
            'infos_bancaires' => $this->infos_bancaires,
            'products_count' => $this->products_count,
        ];
    }
}
