<?php

namespace App\Http\Backoffice\Premium\Member;

use App\Domain\Message\Actions\ListMemberRequests\ListMemberRequestsAction;
use App\Domain\Message\Actions\ListMemberRequests\ListMemberRequestsInput;
use App\Domain\User\_UserAuth\Models\UserAuth;
use App\Domain\User\_UserGrad\Models\Enums\GradeCode;
use App\Domain\User\_UserProfil\Repository\UserProfileRepository;

/**
 * Liens entre le premium connecté et les autres membres :
 * - filleuls : membres dont il est le parrain ;
 * - demandeurs : membres qui lui ont adressé une demande de statut de membre régulier.
 * Il voit les coordonnées de ces membres seulement, et ne propose le changement G <-> M qu'à eux
 * (règles complètes, vérifiées à l'enregistrement : ChangeGradeValidation).
 */
final class PremiumRelations
{
    /** @param list<int> $filleulIds @param list<int> $demandeurIds */
    private function __construct(
        public readonly int $premiumId,
        public readonly array $filleulIds,
        public readonly array $demandeurIds,
    ) {}

    public static function of(UserAuth $premium, UserProfileRepository $profiles, ListMemberRequestsAction $requests): self
    {
        return new self(
            $premium->id,
            array_map('intval', $profiles->sponsoredMemberIds($premium->id)),
            $requests->execute(ListMemberRequestsInput::fromArray(['premium_id' => $premium->id]))
                ->pluck('expediteur_id')->map(fn ($id) => (int) $id)->unique()->values()->all(),
        );
    }

    public function isFilleul(int $id): bool
    {
        return in_array($id, $this->filleulIds, true);
    }

    public function isDemandeur(int $id): bool
    {
        return in_array($id, $this->demandeurIds, true);
    }

    public function seesContact(int $id): bool
    {
        return $this->isFilleul($id) || $this->isDemandeur($id);
    }

    /** @return list<int> filleuls et demandeurs */
    public function relatedIds(): array
    {
        return array_values(array_unique([...$this->filleulIds, ...$this->demandeurIds]));
    }

    /** Grade proposé (G -> M, M -> G) si le premium peut le changer, sinon null. */
    public function gradeChangeFor(UserAuth $member): ?GradeCode
    {
        $parrainId = $member->profile?->parrain_id;
        $allowed = $member->id !== $this->premiumId
            && ($parrainId === $this->premiumId || ($parrainId === null && $this->isDemandeur($member->id)));

        return match (true) {
            ! $allowed => null,
            $member->gradeCode() === GradeCode::General => GradeCode::Regulier,
            $member->gradeCode() === GradeCode::Regulier => GradeCode::General,
            default => null,
        };
    }
}
