<?php

namespace App\Domain\Product\Actions\SettleProduct;

use App\Domain\User\_UserAuth\Models\UserAuth;
use App\_Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\Validator;

final class SettleProductValidation
{
    public function rules(): array
    {
        return [
            'produit_id' => ['required', 'integer', 'exists:products,id'],
        ];
    }

    public function validate(array $data, UserAuth $actor): SettleProductInput
    {
        if (! $actor->isAdmin()) {
            throw BusinessRuleException::forbidden();
        }

        return SettleProductInput::fromArray(Validator::make($data, $this->rules())->validate());
    }
}
