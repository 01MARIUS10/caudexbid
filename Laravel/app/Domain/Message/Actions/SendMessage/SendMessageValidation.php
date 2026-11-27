<?php

namespace App\Domain\Message\Actions\SendMessage;

use App\Domain\Message\Models\Enums\MessageType;
use App\Domain\User\_UserAuth\Actions\FindMember\FindMemberAction;
use App\Domain\User\_UserAuth\Actions\FindMember\FindMemberInput;
use App\Domain\User\_UserGrad\Models\Enums\GradeCode;
use App\_Shared\Exceptions\BusinessRuleException;

/**
 * Qui écrit à qui (UserAuth::canMessage) :
 * - membre général (G) et membre régulier (M) : uniquement aux membres premium ;
 * - membre premium (P) et administrateur (A) : à n'importe quel membre ;
 * - une demande de statut de membre régulier va d'un G vers un premium.
 */
final class SendMessageValidation
{
    public function __construct(private readonly FindMemberAction $findMember) {}

    public function validate(SendMessageInput $input): void
    {
        $recipient = $this->findMember->execute(new FindMemberInput($input->destinataireId));

        if (! $input->expediteur->canMessage($recipient)) {
            throw BusinessRuleException::forbidden('Les membres généraux et réguliers ne peuvent écrire qu\'aux membres premium.');
        }

        if ($input->type === MessageType::RegularMemberRequest) {
            if (! $recipient->isPremium()) {
                throw new BusinessRuleException('La demande de statut doit être adressée à un membre premium.');
            }
            if (! $input->expediteur->hasGrade(GradeCode::General)) {
                throw new BusinessRuleException('Seul un membre général peut demander le statut de membre régulier.');
            }
        }
    }
}
