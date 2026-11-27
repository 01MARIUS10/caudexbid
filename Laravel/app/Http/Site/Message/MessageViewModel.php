<?php

namespace App\Http\Site\Message;

use App\Domain\Message\Models\Message;
use App\Domain\User\_UserAuth\Models\UserAuth;
use App\_Shared\Support\MemberDirectory;
use App\_Shared\ViewModels\ViewModel;
use Illuminate\Support\Str;

/**
 * Un message vu par un membre (site) : liste « Messages reçus / envoyés » et lecture.
 * Le correspondant est l'expéditeur (message reçu) ou le destinataire (message envoyé).
 *
 * @mixin \App\Domain\Message\Models\Message
 */
class MessageViewModel extends ViewModel
{
    public function __construct(Message $resource, private readonly UserAuth $viewer, private readonly MemberDirectory $members)
    {
        parent::__construct($resource);
    }

    protected function present(): array
    {
        $recu = $this->destinataire_id === $this->viewer->id;
        $correspondantId = $recu ? $this->expediteur_id : $this->destinataire_id;
        $expediteur = $this->members->member($this->expediteur_id);
        $tz = config('caudexbid.display_timezone');

        return [
            'id' => $this->id,
            'recu' => $recu,
            'type' => $this->type->value,
            'type_texte' => __('message.types.'.$this->type->value),
            'correspondant' => $this->members->identifiant($correspondantId) ?? __('message.unknown_member'),
            'correspondant_grade' => $this->members->grade($correspondantId),
            'memo' => $this->memo,
            'apercu' => Str::limit(Str::squish($this->memo), 140),
            'envoye_le_texte' => $this->envoye_le->copy()->tz($tz)->format('Y-m-d H:i'),
            'non_lu' => $recu && $this->lu_le === null,
            'lu_le_texte' => $this->lu_le?->copy()->tz($tz)->format('Y-m-d H:i'),
            'url' => route('site.messages.show', $this->id),
            // Répondre : seulement si j'ai le droit d'écrire à l'expéditeur (G et M : aux premium uniquement).
            'repondre_url' => $recu && $expediteur && $this->viewer->canMessage($expediteur)
                ? route('site.messages.create', ['a' => $this->expediteur_id])
                : null,
        ];
    }
}
