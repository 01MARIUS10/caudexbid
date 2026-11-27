<?php

namespace App\Http\Site\Message;

use App\Domain\Message\Models\Enums\MessageType;
use App\Domain\User\_UserAuth\Models\UserAuth;
use App\Domain\User\_UserGrad\Models\Enums\GradeCode;
use App\_Shared\ViewModels\ViewModel;
use Illuminate\Support\Collection;

/**
 * Écran « Écrire un message » : destinataires autorisés groupés par grade (A, P, M, G), types de message proposés,
 * valeurs présélectionnées (lien « écrire à … » ou « Répondre »).
 *
 * @mixin \App\Domain\User\_UserAuth\Models\UserAuth l'expéditeur
 */
class MessageFormViewModel extends ViewModel
{
    /** @param Collection<int, UserAuth> $recipients destinataires autorisés (ListMessageRecipientsAction) */
    public function __construct(UserAuth $sender, private readonly Collection $recipients, private readonly ?int $to, private readonly ?string $type)
    {
        parent::__construct($sender);
    }

    protected function present(): array
    {
        /** @var UserAuth $sender */
        $sender = $this->resource;

        $groupes = [];
        foreach ([GradeCode::Admin, GradeCode::Premium, GradeCode::Regulier, GradeCode::General] as $grade) {
            $membres = $this->recipients->filter(fn (UserAuth $m) => $m->gradeCode() === $grade)
                ->sortBy('identifiant')
                ->map(fn (UserAuth $m) => ['id' => $m->id, 'identifiant' => $m->identifiant])
                ->values()->all();
            if ($membres) {
                $groupes[] = ['label' => __('member.grades.'.$grade->value), 'membres' => $membres];
            }
        }

        // Demande de statut et enregistrement : messages d'un membre général à un premium.
        $types = $sender->hasGrade(GradeCode::General)
            ? [MessageType::General, MessageType::RegularMemberRequest, MessageType::Registration]
            : [MessageType::General];

        $selectedType = MessageType::tryFrom((string) $this->type);

        return [
            'groupes' => $groupes,
            'aucun_destinataire' => $groupes === [],
            'destinataire_id' => $this->recipients->contains('id', $this->to) ? $this->to : null,
            'types' => array_map(fn (MessageType $t) => ['value' => $t->value, 'label' => __('message.types.'.$t->value)], $types),
            'plusieurs_types' => count($types) > 1,
            'type' => in_array($selectedType, $types, true) ? $selectedType->value : MessageType::General->value,
            // Rappel de la règle sous le choix du destinataire.
            'aide_destinataire' => $sender->canMessageAnyone() ? __('message.hint_anyone') : __('message.hint_premium_only'),
        ];
    }
}
