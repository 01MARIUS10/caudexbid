<?php

namespace App\Http\Api\Message;

use App\Domain\Message\Models\Message;
use App\_Shared\Support\MemberDirectory;
use App\_Shared\ViewModels\ViewModel;

/** @mixin \App\Domain\Message\Models\Message */
class MessageViewModel extends ViewModel
{
    public function __construct(Message $resource, protected readonly MemberDirectory $members)
    {
        parent::__construct($resource);
    }

    protected function present(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'expediteur' => $this->members->identifiant($this->expediteur_id),
            'destinataire' => $this->members->identifiant($this->destinataire_id),
            'memo' => $this->memo,
            'envoye_le' => $this->envoye_le,
            'lu_le' => $this->lu_le,
        ];
    }
}
