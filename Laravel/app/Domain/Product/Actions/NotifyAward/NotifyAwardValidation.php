<?php

namespace App\Domain\Product\Actions\NotifyAward;

use App\Domain\Product\Models\Product;
use App\_Shared\Exceptions\BusinessRuleException;

final class NotifyAwardValidation
{
    public function validate(NotifyAwardInput $input): void
    {
        if (! Product::whereKey($input->produitId)->exists()) {
            throw new BusinessRuleException('Produit introuvable.', 404);
        }
    }
}
