<?php

namespace App\Domain\Message\Actions\MarkMessageRead;

use App\Domain\Message\Models\Message;
use App\Domain\Message\Repository\MessageRepository;

final class MarkMessageReadAction
{
    public function __construct(
        private readonly MarkMessageReadValidation $validation,
        private readonly MessageRepository $messages,
    ) {}

    public function execute(MarkMessageReadInput $input): Message
    {
        $this->validation->validate($input);

        return $this->messages->markRead($this->messages->find($input->messageId));
    }
}
