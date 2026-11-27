<?php

namespace App\Domain\Message\Actions\MarkMessageRead;

use App\Domain\Message\Repository\MessageRepository;
use App\_Shared\Exceptions\BusinessRuleException;

final class MarkMessageReadValidation
{
    public function __construct(private readonly MessageRepository $messages) {}

    /** Seul le destinataire peut marquer un message comme lu. */
    public function validate(MarkMessageReadInput $input): void
    {
        if ($this->messages->find($input->messageId)->destinataire_id !== $input->readerId) {
            throw BusinessRuleException::forbidden('Ce message ne vous est pas destiné.');
        }
    }
}
