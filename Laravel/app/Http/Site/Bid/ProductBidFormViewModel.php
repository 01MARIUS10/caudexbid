<?php

namespace App\Http\Site\Bid;

use App\Http\Site\Product\ProductShowViewModel;

use App\_Shared\Support\Money;
use Illuminate\Http\Resources\MissingValue;

/**
 * Écran web « clic sur Enchérir » (site.product.bid) : formulaire d'enchère d'un lot.
 *
 * Reprend ProductShowViewModel (médias, lot, prix publiés seulement dans les 48 h, SOLD) et ajoute :
 * - montant proposé au départ et minimum (prochaine enchère minimale), pas d'enchère pour les flèches ˄ ˅ ;
 * - meilleur enchérisseur : il ne surenchérit pas sur lui-même, il peut seulement relever son plafond « Proxy bid » ;
 * - plafond « Proxy bid » déjà enregistré ;
 * - achat immédiat possible ou non, texte de la confirmation.
 *
 * Avant les 48 h, aucun montant (prix actuel, minimum, achat immédiat) n'est transmis : le champ est vide.
 *
 * @mixin \App\Domain\Product\Models\Product
 */
class ProductBidFormViewModel extends ProductShowViewModel
{
    protected function present(): array
    {
        $data = parent::present();

        if ($data['est_vendu']) {
            return $data;
        }

        $visible = $data['prix_visible'];
        $meilleur = (bool) $this->value($data, 'est_meilleur_encherisseur');
        $minimum = $visible ? Money::fromCents($this->prochaineEnchereMinimaleCents()) : null;
        $monPlafond = $this->value($data, 'mon_plafond');
        $plafond = ($monPlafond['est_actif'] ?? false) ? $monPlafond['plafond'] : null;
        $achat = $this->value($data, 'prix_achat_immediat');

        return [
            ...$data,
            'pas' => $this->pas_enchere,
            'pas_texte' => __('bid.increment', ['amount' => Money::format($this->pas_enchere)]),
            // Meilleur enchérisseur : le montant n'est pas modifiable (prix actuel), seul le plafond l'est.
            'montant_initial' => $meilleur ? $this->prix_actuel : $minimum,
            'montant_min' => $meilleur ? $this->prix_actuel : $minimum,
            'montant_min_texte' => $minimum !== null && ! $meilleur ? __('bid.min_hint', ['amount' => Money::format($minimum)]) : null,
            'montant_modifiable' => ! $meilleur,
            // « Proxy bid » : obligatoire (coché) pour le meilleur enchérisseur, coché d'office si un plafond est actif.
            'proxy_force' => $meilleur,
            'proxy_coche' => $meilleur || $plafond !== null,
            'plafond_initial' => $plafond,
            // Achat immédiat : seulement si le prix est publié (48 h) et le lot pas encore acheté.
            'peut_acheter' => $achat !== null && $this->isOpenForBids(),
            'achat_confirmation_texte' => $achat !== null
                ? __('bid.buy_confirm_text', ['lot' => $this->numero_lot, 'amount' => Money::format($achat)])
                : null,
        ];
    }

    /** Valeur d'une clé du parent ; null si elle est omise (MissingValue : retirée seulement par toArray()). */
    private function value(array $data, string $key): mixed
    {
        $value = $data[$key] ?? null;

        return $value instanceof MissingValue ? null : $value;
    }
}
