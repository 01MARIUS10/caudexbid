<?php

namespace App\Http\Site\Product;

use App\Http\Site\_Shared\MemberShell;
use App\Http\Controllers\Controller;
use App\Domain\Product\Models\Enums\ProductStatus;
use App\Domain\Product\Repository\ProductRepository;
use App\Http\Site\Product\ProductShowViewModel;
use App\Domain\Product\_ProductBid\Repository\ProductBidRepository;
use App\Domain\User\_UserAuth\Actions\ListMembers\ListMembersAction;
use App\Domain\User\_UserAuth\Models\UserAuth;
use App\_Shared\Support\MemberDirectory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * « Clic sur la photo » : écran de détail d'un lot (membre connecté).
 * Le controller charge les données ; ProductShowViewModel les met en forme (règles 48 h, SOLD, bouton « Enchérir »,
 * médias, tailles, temps restant…) ; la vue ne fait qu'afficher.
 */
class ProductController extends Controller
{
    public function show(
        Request $request,
        int $product,
        MemberShell $shell,
        ProductRepository $products,
        ProductBidRepository $bids,
        ListMembersAction $members,
    ): View|RedirectResponse {
        /** @var UserAuth $user */
        $user = $request->user();

        // Membre général : la liste des lots seulement, pas leur fiche.
        if (! $user->canViewLotDetail()) {
            return redirect()->route('site.home')->with('status', __('member.detail_reserved'));
        }

        $model = $products->find($product);
        abort_if(! $model || $model->statut === ProductStatus::Draft, 404);

        return view('product::show', [
            ...$shell->data($user),
            'product' => ProductShowViewModel::make(
                $model,
                $user,
                MemberDirectory::load($members, [$model->adjudicataireId()]),
                $bids->proxyOf($model->id, $user->id),
            )->toArray(),
        ]);
    }
}
