<?php

namespace App\Domain\Message\Actions\ListMessageRecipients;

final class ListMessageRecipientsValidation
{
    /** Lecture : aucune règle métier (le filtrage se fait dans l'Action). */
    public function validate(ListMessageRecipientsInput $input): void {}
}
