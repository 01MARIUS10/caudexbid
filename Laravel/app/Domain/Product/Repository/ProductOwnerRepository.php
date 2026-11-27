<?php

namespace App\Domain\Product\Repository;

use App\Domain\Product\Models\ProductOwner;
use Illuminate\Support\Collection;

class ProductOwnerRepository
{
    public function all(): Collection
    {
        return ProductOwner::orderBy('nom')->get();
    }

    public function create(array $attributes): ProductOwner
    {
        return ProductOwner::create($attributes);
    }
}
