<?php

namespace App\Domain\Message\Actions\ListMessageRecipients;

use App\Domain\User\_UserAuth\Actions\ListMembers\ListMembersAction;
use App\Domain\User\_UserAuth\Actions\ListMembers\ListMembersInput;
use App\Domain\User\_UserAuth\Models\UserAuth;
use App\Domain\User\_UserGrad\Models\Enums\GradeCode;
use Illuminate\Support\Collection;

/**
 * Destinataires possibles (même règle que SendMessageValidation, via UserAuth::canMessage) :
 * premium et administrateur → tous les membres ; général et régulier → les membres premium. Jamais soi-même.
 */
final class ListMessageRecipientsAction
{
    public function __construct(
        private readonly ListMessageRecipientsValidation $validation,
        private readonly ListMembersAction $members,
    ) {}

    /** @return Collection<int, UserAuth> grade et profil chargés */
    public function execute(ListMessageRecipientsInput $input): Collection
    {
        $this->validation->validate($input);
        $sender = $input->expediteur;

        $grades = $sender->canMessageAnyone() ? null : [GradeCode::Premium];

        return $this->members->execute(new ListMembersInput(grades: $grades))
            ->filter(fn (UserAuth $m) => $sender->canMessage($m))
            ->values();
    }
}
