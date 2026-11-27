<?php

namespace App\Http\Api\Achat;

use App\Domain\Product\_ProductAchat\Models\ProductAchat;
use App\_Shared\Support\MemberDirectory;
use App\_Shared\ViewModels\ViewModel;

/** @mixin \App\Domain\Product\_ProductAchat\Models\ProductAchat */
class ProductAchatViewModel extends ViewModel
{
    public function __construct(ProductAchat $resource, protected readonly MemberDirectory $members)
    {
        parent::__construct($resource);
    }

    protected function present(): array
    {
        return [
            'produit_id' => $this->produit_id,
            'prix' => $this->prix,
            'acheteur' => $this->members->identifiant($this->acheteur_id),
            'achete_le' => $this->achete_le,
        ];
    }
}
