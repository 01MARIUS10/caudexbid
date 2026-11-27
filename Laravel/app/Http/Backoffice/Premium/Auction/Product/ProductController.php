<?php

namespace App\Http\Backoffice\Premium\Auction\Product;

use App\_Shared\Support\MemberDirectory;
use App\Domain\Product\_ProductBid\Repository\ProductBidRepository;
use App\Domain\Product\Models\Enums\ProductStatus;
use App\Domain\Product\Repository\DocumentRepository;
use App\Domain\Product\Repository\ProductAuctionSessionRepository;
use App\Domain\Product\Repository\ProductRepository;
use App\Domain\User\_UserAuth\Actions\ListMembers\ListMembersAction;
use App\Http\Backoffice\_Shared\ProductAuctionSessionBoViewModel;
use App\Http\Backoffice\_Shared\ProductBidBoViewModel;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Lots (lecture seule, sans les brouillons) : liste filtrable et fiche.
 * La fiche montre les enchères placées, jamais les plafonds des enchères automatiques ;
 * avant les 48 h précédant la clôture, ni prix actuel ni enchères (PremiumProductViewModel).
 */
class ProductController extends Controller
{
    public function index(Request $request, ProductRepository $products, ProductAuctionSessionRepository $sessions, ListMembersAction $members): View
    {
        $statut = ProductStatus::tryFrom((string) $request->query('statut'));
        $page = $products->search(
            $request->integer('session') ?: null,
            $statut === ProductStatus::Draft ? null : $statut,
            $request->query('q'),
            publishedOnly: true,
        );
        $directory = MemberDirectory::load($members, collect($page->items())->flatMap(fn ($p) => [$p->auteur_prix_actuel_id, $p->achat?->acheteur_id]));

        return view('premium-product::index', [
            'products' => PremiumProductViewModel::collection($page, fn ($p) => new PremiumProductViewModel($p, $directory)),
            'sessions' => ProductAuctionSessionBoViewModel::collection($sessions->all()),
            'statuts' => array_values(array_filter(ProductStatus::cases(), fn ($s) => $s !== ProductStatus::Draft)),
        ]);
    }

    public function show(int $product, ProductRepository $products, ProductBidRepository $bids, DocumentRepository $documents, ListMembersAction $members): View
    {
        $model = $products->find($product);
        abort_if(! $model || $model->statut === ProductStatus::Draft, 404);
        $model->load('proprietaire', 'plante');

        // Enchères : publiées avec les prix (48 h avant la clôture).
        $history = $model->isPriceVisible() ? $bids->history($model->id) : collect();
        $directory = MemberDirectory::load($members, [
            $model->auteur_prix_actuel_id, $model->achat?->acheteur_id, $model->adjudicataireId(), ...$history->pluck('membre_id')->all(),
        ]);

        return view('premium-product::show', [
            'product' => PremiumProductViewModel::make($model, $directory),
            'bids' => ProductBidBoViewModel::collection($history, fn ($b) => new ProductBidBoViewModel($b, $directory)),
            'shares' => $model->statut->isUnsettledSale() ? $documents->shares($model) : null,
            'winner' => ($id = $model->adjudicataireId()) ? ['id' => $id, 'identifiant' => $directory->identifiant($id)] : null,
        ]);
    }
}
