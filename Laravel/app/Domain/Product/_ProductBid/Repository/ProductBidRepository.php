<?php

namespace App\Domain\Product\_ProductBid\Repository;

use App\Domain\Product\Models\Product;
use App\Domain\Product\_ProductBid\Models\ProductBid;
use App\Domain\Product\_ProductBid\Models\ProductProxyPlafondBid;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ProductBidRepository
{
    public function create(array $attributes): ProductBid
    {
        return ProductBid::create($attributes);
    }

    public function markExtension(ProductBid $bid): void
    {
        $bid->forceFill(['a_prolonge' => true])->save();
    }

    public function history(int $produitId): Collection
    {
        return ProductBid::where('produit_id', $produitId)
            ->orderByDesc('id')
            ->get();
    }

    /** Toutes les enchères (back office), filtres : session, membre. */
    /**
     * @param  CarbonInterface|null  $pricesPublishedAt  seulement les enchères des lots dont les prix sont publiés à ce moment
     *                                                   (48 h avant la clôture effective, Product::isPriceVisible)
     */
    public function search(?int $sessionId = null, ?int $membreId = null, int $perPage = 50, ?CarbonInterface $pricesPublishedAt = null, ?int $produitId = null): LengthAwarePaginator
    {
        return ProductBid::with('produit')
            ->when($pricesPublishedAt, fn ($q) => $q->whereHas('produit', fn ($p) => $this->pricesPublished($p, $pricesPublishedAt)))
            ->when($sessionId, fn ($q) => $q->whereHas('produit', fn ($p) => $p->where('session_enchere_id', $sessionId)))
            ->when($produitId, fn ($q) => $q->where('produit_id', $produitId))
            ->when($membreId, fn ($q) => $q->where('membre_id', $membreId))
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /** Plafonds (proxy) d'un lot, du plus haut au plus bas. */
    public function proxiesOf(int $produitId): Collection
    {
        return ProductProxyPlafondBid::where('produit_id', $produitId)
            ->orderByDesc('plafond')
            ->get();
    }

    public function distinctBidderCount(int $produitId): int
    {
        return ProductBid::where('produit_id', $produitId)->distinct()->count('membre_id');
    }

    public function proxyOf(int $produitId, int $membreId): ?ProductProxyPlafondBid
    {
        return ProductProxyPlafondBid::where('produit_id', $produitId)->where('membre_id', $membreId)->first();
    }

    public function saveProxy(int $produitId, int $membreId, string $plafond): ProductProxyPlafondBid
    {
        return ProductProxyPlafondBid::updateOrCreate(
            ['produit_id' => $produitId, 'membre_id' => $membreId],
            ['plafond' => $plafond, 'est_actif' => true],
        );
    }

    /** Plafonds actifs des autres membres, du plus haut au plus bas (le plus ancien gagne à égalité). */
    public function activeChallengers(int $produitId, int $excludeMembreId): Collection
    {
        return ProductProxyPlafondBid::where('produit_id', $produitId)
            ->where('est_actif', true)
            ->where('membre_id', '!=', $excludeMembreId)
            ->orderByDesc('plafond')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    public function deactivate(ProductProxyPlafondBid $proxy): void
    {
        $proxy->forceFill(['est_actif' => false])->save();
    }

    public function deactivateAll(int $produitId): void
    {
        ProductProxyPlafondBid::where('produit_id', $produitId)->update(['est_actif' => false]);
    }

    /**
     * Filtre « Lot » de l'historique des enchères : lots ayant au moins une enchère (de la session choisie),
     * [id => « numéro · nom »], du plus récent au plus ancien.
     */
    public function lotOptions(?int $sessionId = null, ?CarbonInterface $pricesPublishedAt = null): Collection
    {
        return Product::whereHas('bids')
            ->when($sessionId, fn ($q) => $q->where('session_enchere_id', $sessionId))
            ->when($pricesPublishedAt, fn ($q) => $this->pricesPublished($q, $pricesPublishedAt))
            ->orderByDesc('numero_lot')
            ->get(['id', 'numero_lot', 'nom'])
            ->mapWithKeys(fn (Product $p) => [$p->id => $p->numero_lot.' · '.$p->nom]);
    }

    /** Lots dont les prix sont publiés à $at (48 h avant la clôture effective, Product::isPriceVisible). */
    private function pricesPublished($query, CarbonInterface $at)
    {
        return $query->where('cloture_effective_le', '<=', $at->copy()->addHours((int) config('caudexbid.price_visibility_hours')));
    }
}
