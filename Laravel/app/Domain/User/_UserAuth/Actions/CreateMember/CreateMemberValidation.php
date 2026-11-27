<?php

namespace App\Domain\User\_UserAuth\Actions\CreateMember;

use App\Domain\User\_UserAuth\Repository\UserAuthRepository;
use App\Domain\User\_UserGrad\Models\Enums\GradeCode;
use App\_Shared\Exceptions\BusinessRuleException;

/**
 * - Administrateur : tout grade ; parrain facultatif, obligatoirement premium.
 * - Premium : grade G ou M seulement, et il est lui-même le parrain du nouveau membre.
 * - Autres grades : refusé.
 */
final class CreateMemberValidation
{
    public function __construct(private readonly UserAuthRepository $users) {}

    public function validate(CreateMemberInput $input): void
    {
        $creator = $input->creator;

        if ($creator->isPremium()) {
            if (! in_array($input->grade, [GradeCode::General, GradeCode::Regulier], true)) {
                throw BusinessRuleException::forbidden('Un membre premium ne peut créer que des membres généraux (G) ou réguliers (M).');
            }
            if ($input->parrainId !== $creator->id) {
                throw BusinessRuleException::forbidden('Un membre créé par un premium a ce premium pour parrain.');
            }

            return;
        }

        if (! $creator->isAdmin()) {
            throw BusinessRuleException::forbidden();
        }

        if ($input->parrainId !== null && ! $this->users->isPremium($input->parrainId)) {
            throw new BusinessRuleException('Le parrain doit être un membre premium.');
        }
    }
}
