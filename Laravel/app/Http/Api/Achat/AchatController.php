<?php

namespace App\Http\Api\Achat;

use App\Http\Controllers\Controller;
use App\Http\_Shared\ProductDetailViewModel;
use App\Domain\Product\_ProductAchat\Actions\BuyNow\BuyNowAction;
use App\Domain\Product\_ProductAchat\Actions\BuyNow\BuyNowValidation;
use App\Domain\Product\_ProductAchat\Actions\DefineBuyNowPrice\DefineBuyNowPriceAction;
use App\Domain\Product\_ProductAchat\Actions\DefineBuyNowPrice\DefineBuyNowPriceValidation;
use App\Http\Api\Achat\ProductAchatViewModel;
use App\Domain\Product\Repository\ProductRepository;
use App\Domain\Product\_ProductBid\Repository\ProductBidRepository;
use App\Domain\User\_UserAuth\Actions\ListMembers\ListMembersAction;
use App\_Shared\Support\MemberDirectory;
use Illuminate\Http\Request;

class AchatController extends Controller
{
    /** Administrateur : définit le prix d'achat immédiat d'un lot. */
    public function define(Request $request, int $product, DefineBuyNowPriceValidation $validation, DefineBuyNowPriceAction $action, ListMembersAction $members): ProductAchatViewModel
    {
        $achat = $action->execute($validation->validate(['produit_id' => $product] + $request->all(), $request->user()));

        return new ProductAchatViewModel($achat, MemberDirectory::forColumns($members, [$achat], 'acheteur_id'));
    }

    /** « Décider l'achat immédiat » après confirmation : le lot passe en SOLD. */
    public function buy(Request $request, int $product, BuyNowValidation $validation, BuyNowAction $action, ProductRepository $products, ProductBidRepository $bids, ListMembersAction $members): ProductDetailViewModel
    {
        $bought = $action->execute($validation->validate(['produit_id' => $product] + $request->all(), $request->user()));
        $viewer = $request->user();

        $produit = $products->find($bought->id);

        return new ProductDetailViewModel($produit, $viewer, MemberDirectory::load($members, [$produit->adjudicataireId()]), $bids->proxyOf($bought->id, $viewer->id));
    }
}
