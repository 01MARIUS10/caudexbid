<?php

namespace App\Domain\Message\Actions\ListMessageRecipients;

use App\Domain\User\_UserAuth\Models\UserAuth;

/** « Écrire un message » : membres à qui l'expéditeur peut écrire. */
final readonly class ListMessageRecipientsInput
{
    public function __construct(public UserAuth $expediteur) {}
}
