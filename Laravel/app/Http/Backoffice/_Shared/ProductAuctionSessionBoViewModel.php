<?php

namespace App\Http\Backoffice\_Shared;

use App\Domain\Product\Models\Enums\AuctionSessionStatus;
use App\_Shared\ViewModels\ViewModel;

/**
 * Session d'enchères pour le back office (dates en Carbon, formatées en KST par la vue).
 *
 * @mixin \App\Domain\Product\Models\ProductAuctionSession
 */
class ProductAuctionSessionBoViewModel extends ViewModel
{
    protected function present(): array
    {
        $tz = config('caudexbid.display_timezone');

        return [
            'id' => $this->id,
            'titre' => $this->titre,
            'statut' => $this->statut->value,
            'debut_le' => $this->debut_le,
            'cloture_le' => $this->cloture_le,
            'products_count' => $this->products_count,
            // Modifier le créneau : session programmée ou ouverte seulement ; le début, tant qu'elle n'a pas commencé.
            'creneau_modifiable' => in_array($this->statut, [AuctionSessionStatus::Scheduled, AuctionSessionStatus::Open], true),
            'debut_modifiable' => in_array($this->statut, [AuctionSessionStatus::Scheduled, AuctionSessionStatus::Open], true) && $this->debut_le->isFuture(),
            // Valeurs des champs datetime-local (heure KST).
            'debut_le_saisie' => $this->debut_le->copy()->tz($tz)->format('Y-m-d\TH:i'),
            'cloture_le_saisie' => $this->cloture_le->copy()->tz($tz)->format('Y-m-d\TH:i'),
            // Créneau incohérent (clôture avant le début) : signalé dans la liste.
            'creneau_invalide' => ! $this->cloture_le->greaterThan($this->debut_le),
            'debut_le_texte' => $this->debut_le->copy()->tz($tz)->format('Y-m-d H:i'),
            'lots_en_vente' => (int) ($this->lots_en_vente_count ?? 0),
        ];
    }
}
