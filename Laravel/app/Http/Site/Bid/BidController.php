<?php

namespace App\Http\Site\Bid;

use App\Http\Site\_Shared\MemberShell;
use App\Http\Controllers\Controller;
use App\Domain\Product\Models\Enums\ProductStatus;
use App\Domain\Product\Repository\ProductRepository;
use App\Http\Site\Bid\ProductBidFormViewModel;
use App\Domain\Product\_ProductAchat\Actions\BuyNow\BuyNowAction;
use App\Domain\Product\_ProductAchat\Actions\BuyNow\BuyNowValidation;
use App\Domain\Product\_ProductBid\Actions\PlaceBid\PlaceBidAction;
use App\Domain\Product\_ProductBid\Actions\PlaceBid\PlaceBidValidation;
use App\Domain\Product\_ProductBid\Repository\ProductBidRepository;
use App\Domain\User\_UserAuth\Actions\ListMembers\ListMembersAction;
use App\Domain\User\_UserAuth\Models\UserAuth;
use App\_Shared\Support\MemberDirectory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * « Clic sur Enchérir » : écran d'enchère d'un lot.
 * - montant (flèches ˄ ˅ par pas d'enchère, supérieur au prix actuel) + « Valider » ;
 * - case « Proxy bid » et son plafond ;
 * - case « Achat immédiat » : confirmation, puis le lot passe en SOLD.
 * Règles métier : PlaceBidAction / BuyNowAction. Mise en forme : ProductBidFormViewModel.
 * Erreurs (validation, BusinessRuleException) : retour au formulaire avec le message (bootstrap/app.php).
 */
class BidController extends Controller
{
    public function create(
        Request $request,
        int $product,
        MemberShell $shell,
        ProductRepository $products,
        ProductBidRepository $bids,
        ListMembersAction $members,
    ): View|RedirectResponse {
        /** @var UserAuth $user */
        $user = $request->user();

        // Membre général : la liste des lots seulement, ni fiche ni écran d'enchère.
        if (! $user->canViewLotDetail()) {
            return redirect()->route('site.home')->with('status', __('member.detail_reserved'));
        }

        $model = $products->find($product);
        abort_if(! $model || $model->statut === ProductStatus::Draft, 404);

        // Grade sans droit d'enchère (A), enchère close ou pas encore ouverte : retour au détail, qui en donne la raison.
        // Un lot SOLD reste affiché ici (après un achat immédiat : SOLD à la place du prix actuel).
        if (! $model->statut->isUnsettledSale() && (! $user->canBid() || ! $model->isOpenForBids())) {
            return redirect()->route('site.product.show', $model->id);
        }

        return view('bid::create', [
            ...$shell->data($user),
            'product' => ProductBidFormViewModel::make(
                $model,
                $user,
                MemberDirectory::load($members, [$model->adjudicataireId()]),
                $bids->proxyOf($model->id, $user->id),
            )->toArray(),
        ]);
    }

    /** Bouton « Valider » : enchère manuelle, avec ou sans « Proxy bid ». */
    public function store(Request $request, int $product, PlaceBidValidation $validation, PlaceBidAction $action): RedirectResponse
    {
        $result = $action->execute($validation->validate(
            ['produit_id' => $product] + $request->only('montant', 'proxy', 'plafond'),
            $request->user(),
        ));

        $messages = [match (true) {
            $result['bid'] === null => __('bid.proxy_raised'),
            $result['est_meilleur_encherisseur'] => __('bid.placed_top'),
            default => __('bid.placed_outbid'),
        }];
        if ($result['prolongation']) {
            $messages[] = __('bid.extended', ['n' => config('caudexbid.soft_close.extension_minutes')]);
        }

        return redirect()->route('site.product.bid', $product)->with('success', implode(' ', $messages));
    }

    /** Case « Achat immédiat » confirmée : le lot passe en SOLD. */
    public function buy(Request $request, int $product, BuyNowValidation $validation, BuyNowAction $action): RedirectResponse
    {
        $action->execute($validation->validate(['produit_id' => $product] + $request->only('confirmation'), $request->user()));

        return redirect()->route('site.product.bid', $product)->with('success', __('bid.bought'));
    }
}
