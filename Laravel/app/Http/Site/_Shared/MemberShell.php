<?php

namespace App\Http\Site\_Shared;

use App\Domain\Message\Actions\CountUnreadMessages\CountUnreadMessagesAction;
use App\Domain\Message\Models\Enums\MessageType;
use App\Domain\Message\Actions\CountUnreadMessages\CountUnreadMessagesInput;
use App\Domain\Product\Models\ProductAuctionSession;
use App\Domain\Product\Repository\ProductAuctionSessionRepository;
use App\Domain\User\_UserAuth\Actions\ListMembers\ListMembersAction;
use App\Domain\User\_UserAuth\Actions\ListMembers\ListMembersInput;
use App\Domain\User\_UserAuth\Models\UserAuth;
use App\Domain\User\_UserGrad\Models\Enums\GradeCode;
use Carbon\CarbonInterface;

/**
 * Données communes à tous les écrans membre (composant x-site.member-layout) :
 * bandeau défilant, membre connecté (identifiant, grade, messages non lus) et liste des membres premium du pied de page.
 */
class MemberShell
{
    public function __construct(
        private readonly ProductAuctionSessionRepository $sessions,
        private readonly ListMembersAction $members,
        private readonly CountUnreadMessagesAction $unread,
    ) {}

    /** Session en cours (null hors session). */
    public function currentSession(): ?ProductAuctionSession
    {
        return $this->sessions->current();
    }

    /** @return array{ticker: array, user: array, premiums: \Illuminate\Support\Collection} */
    public function data(UserAuth $user, ?ProductAuctionSession $current = null): array
    {
        $current ??= $this->sessions->current();

        return [
            'ticker' => $this->ticker($current),
            'user' => [
                'identifiant' => $user->identifiant,
                'grade' => $user->gradeCode()->value,
                'is_admin' => $user->isAdmin(),
                // Lien « Back office » : celui de l'administrateur (A) ou le back office premium (P).
                'backoffice_url' => match (true) {
                    $user->isAdmin() => route('bo.dashboard'),
                    $user->isPremium() => route('bo.premium.home'),
                    default => null,
                },
                'unread' => $this->unread->execute(new CountUnreadMessagesInput($user->id))->count,
            ],
            // Destinataires de « Envoyer un message » (demande de membre régulier, inscription…) : chaque nom ouvre
            // l'écran d'écriture avec ce premium ; pour un membre général, la demande de statut est présélectionnée.
            'premiums' => $this->members->execute(new ListMembersInput(grades: [GradeCode::Premium]))
                ->reject(fn (UserAuth $m) => $m->id === $user->id)
                ->map(fn (UserAuth $m) => [
                    'id' => $m->id,
                    'identifiant' => $m->identifiant,
                    'url' => route('site.messages.create', ['a' => $m->id] + ($user->hasGrade(GradeCode::General)
                        ? ['type' => MessageType::RegularMemberRequest->value] : [])),
                ])
                ->values(),
        ];
    }

    /** Bandeau défilant (aussi affiché aux visiteurs) : date de clôture / temps restant / date de la prochaine enchère. */
    public function ticker(?ProductAuctionSession $current): array
    {
        $next = $this->sessions->next($current?->cloture_le ?? now());
        $tz = config('caudexbid.display_timezone');
        $locale = app()->getLocale();

        return [
            'cloture' => $current?->cloture_le->copy()->tz($tz)->format('Y-m-d H:i'),
            'cloture_iso' => $current?->cloture_le->toIso8601String(),
            'restant' => $current?->cloture_le->isFuture()
                ? $current->cloture_le->copy()->locale($locale)->diffForHumans(['parts' => 2, 'syntax' => CarbonInterface::DIFF_ABSOLUTE])
                : null,
            'prochaine' => $next?->debut_le->copy()->tz($tz)->format('Y-m-d H:i'),
        ];
    }
}
