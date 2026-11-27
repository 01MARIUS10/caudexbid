<?php

namespace App\Http\Backoffice\Premium\Auction\Product;

use App\Http\Backoffice\_Shared\ProductBoViewModel;

/**
 * Lot vu par un membre premium : comme ProductBoViewModel, mais le prix actuel, son auteur, le nombre
 * d'enchérisseurs et la prochaine enchère minimale ne sont publiés que 48 h avant la clôture (règle du site :
 * le premium enchérit lui-même).
 */
class PremiumProductViewModel extends ProductBoViewModel
{
    protected function present(): array
    {
        $data = parent::present();

        if (! $data['prix_publics']) {
            $data['prix_actuel'] = $data['auteur_prix_actuel'] = $data['nb_encherisseurs'] = $data['prochaine_enchere_minimale'] = null;
        }

        return $data;
    }
}
