<?php

namespace App\Domain\Product\_ProductMedia\Actions\DeleteProductMedia;

use App\Domain\User\_UserAuth\Models\UserAuth;
use App\_Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\Validator;

final class DeleteProductMediaValidation
{
    public function rules(): array
    {
        return [
            'media_id' => ['required', 'integer', 'exists:product_media,id'],
        ];
    }

    public function validate(array $data, UserAuth $actor): DeleteProductMediaInput
    {
        if (! $actor->isAdmin()) {
            throw BusinessRuleException::forbidden();
        }

        return DeleteProductMediaInput::fromArray(Validator::make($data, $this->rules())->validate());
    }
}
