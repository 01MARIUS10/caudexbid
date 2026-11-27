<?php

namespace App\Domain\Product\Actions\UpdateAuctionSessionSchedule;

use Carbon\CarbonImmutable;

/** Nouveau créneau d'une session : début et clôture (saisis en KST, stockés en UTC). */
final readonly class UpdateAuctionSessionScheduleInput
{
    public function __construct(
        public int $sessionId,
        public CarbonImmutable $debutLe,
        public CarbonImmutable $clotureLe,
    ) {}

    public static function fromArray(array $data): self
    {
        $tz = config('caudexbid.display_timezone');

        return new self(
            sessionId: (int) $data['session_id'],
            debutLe: CarbonImmutable::parse($data['debut_le'], $tz)->utc(),
            clotureLe: CarbonImmutable::parse($data['cloture_le'], $tz)->utc(),
        );
    }
}
