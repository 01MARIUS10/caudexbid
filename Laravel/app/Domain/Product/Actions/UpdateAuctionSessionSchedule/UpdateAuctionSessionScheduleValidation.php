<?php

namespace App\Domain\Product\Actions\UpdateAuctionSessionSchedule;

use App\Domain\User\_UserAuth\Models\UserAuth;
use App\_Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\Validator;

/**
 * Modification du créneau (début et clôture) d'une session (administrateur).
 * Règles de session (statut, début déjà passé, clôture dans le futur) : vérifiées par l'Action,
 * qui lit la session sous verrou.
 */
final class UpdateAuctionSessionScheduleValidation
{
    public function rules(): array
    {
        return [
            'session_id' => ['required', 'integer', 'exists:product_auction_sessions,id'],
            'debut_le' => ['required', 'date'],
            'cloture_le' => ['required', 'date', 'after:debut_le'],
        ];
    }

    public function messages(): array
    {
        return [
            'debut_le.required' => 'La date de début est obligatoire.',
            'debut_le.date' => 'La date de début n\'est pas valide.',
            'cloture_le.required' => 'La date de clôture est obligatoire.',
            'cloture_le.date' => 'La date de clôture n\'est pas valide.',
            'cloture_le.after' => 'La clôture doit être après le début.',
        ];
    }

    public function validate(array $data, UserAuth $actor): UpdateAuctionSessionScheduleInput
    {
        if (! $actor->isAdmin()) {
            throw BusinessRuleException::forbidden();
        }

        return UpdateAuctionSessionScheduleInput::fromArray(Validator::make($data, $this->rules(), $this->messages())->validate());
    }
}
