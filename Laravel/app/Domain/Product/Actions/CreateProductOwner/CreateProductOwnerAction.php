<?php

namespace App\Domain\Product\Actions\CreateProductOwner;

use App\Domain\Product\Models\ProductOwner;
use App\Domain\Product\Repository\ProductOwnerRepository;

final class CreateProductOwnerAction
{
    public function __construct(private readonly ProductOwnerRepository $owners) {}

    public function execute(CreateProductOwnerInput $input): ProductOwner
    {
        return $this->owners->create([
            'nom' => $input->nom,
            'pays' => $input->pays,
            'email' => $input->email,
            'infos_bancaires' => $input->infosBancaires,
        ]);
    }
}
