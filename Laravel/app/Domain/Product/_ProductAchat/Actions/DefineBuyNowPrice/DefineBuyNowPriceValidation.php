<?php

namespace App\Domain\Product\_ProductAchat\Actions\DefineBuyNowPrice;

use App\Domain\User\_UserAuth\Models\UserAuth;
use App\_Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\Validator;

final class DefineBuyNowPriceValidation
{
    public function rules(): array
    {
        return [
            'produit_id' => ['required', 'integer', 'exists:products,id'],
            'prix' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
        ];
    }

    public function validate(array $data, UserAuth $actor): DefineBuyNowPriceInput
    {
        if (! $actor->isAdmin()) {
            throw BusinessRuleException::forbidden();
        }

        return DefineBuyNowPriceInput::fromArray(Validator::make($data, $this->rules())->validate());
    }
}
