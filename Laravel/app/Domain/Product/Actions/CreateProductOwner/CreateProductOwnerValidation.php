<?php

namespace App\Domain\Product\Actions\CreateProductOwner;

use App\Domain\User\_UserAuth\Models\UserAuth;
use App\_Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\Validator;

final class CreateProductOwnerValidation
{
    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:150'],
            'pays' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:150'],
            'infos_bancaires' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function validate(array $data, UserAuth $actor): CreateProductOwnerInput
    {
        if (! $actor->isAdmin()) {
            throw BusinessRuleException::forbidden();
        }

        return CreateProductOwnerInput::fromArray(Validator::make($data, $this->rules())->validate());
    }
}
