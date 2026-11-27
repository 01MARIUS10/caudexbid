<?php

namespace App\Domain\Message\Actions\CountUnreadMessages;

final readonly class CountUnreadMessagesOutput
{
    public function __construct(public int $count) {}
}
