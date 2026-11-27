<?php

namespace Tests\Feature\Backoffice;

use App\Domain\Product\_ProductAchat\Models\ProductAchat;
use App\Domain\Product\_ProductMedia\Models\ProductMedia;
use App\Domain\Product\Models\Enums\ProductStatus;
use App\Domain\Product\Models\Product;
use App\Domain\Product\Models\ProductAuctionSession;
use App\Domain\Product\Models\ProductOwner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

/**
 * Fiche d'un lot dans le back office admin (/backoffice/produits/{id}) :
 * photos, vidéo et prix d'achat immédiat modifiables seulement avant le début de l'enchère ;
 * pendant l'enchère et après la clôture (adjugé, vendu, invendu), le lot est figé (page et serveur).
 */
class ProductLockTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    /** Lot dont l'enchère commence dans $startsInHours heures (négatif : déjà commencée), avec une photo. */
    private function lot(int $startsInHours, ProductStatus $statut = ProductStatus::Active): Product
    {
        $start = now()->addHours($startsInHours);
        $session = ProductAuctionSession::create(['titre' => 'Session '.$startsInHours, 'debut_le' => $start, 'cloture_le' => $start->copy()->addDays(4), 'statut' => $startsInHours > 0 ? 'scheduled' : 'open']);
        $product = Product::create([
            'session_enchere_id' => $session->id, 'proprietaire_id' => ProductOwner::create(['nom' => 'Pépinière'])->id,
            'numero_lot' => '2612-'.abs($startsInHours), 'nom' => 'Pachypodium', 'prix_depart' => 100, 'pas_enchere' => 10,
            'debut_enchere_le' => $start, 'cloture_prevue_le' => $start->copy()->addDays(4), 'cloture_effective_le' => $start->copy()->addDays(4),
            'statut' => $statut,
        ]);
        ProductMedia::create(['produit_id' => $product->id, 'type' => 'photo', 'position' => 1, 'vue' => 'front', 'chemin' => 'products/x.jpg', 'est_vitrine' => false]);

        return $product;
    }

    private function photo(): array
    {
        return ['type' => 'photo', 'position' => 2, 'vue' => 'side', 'fichier' => UploadedFile::fake()->image('p.jpg')];
    }

    public function test_a_lot_whose_auction_has_not_started_can_still_be_edited(): void
    {
        Storage::fake(config('caudexbid.media.disk'));
        $admin = $this->member('A');
        $lot = $this->lot(48);

        $this->actingAs($admin)->get(route('bo.products.show', $lot->id))->assertOk()
            ->assertSee('Téléverser')->assertSee('Supprimer')->assertSee('Définir un prix')->assertDontSee('Lot non modifiable');

        $this->actingAs($admin)->post(route('bo.products.media.store', $lot->id), $this->photo())->assertSessionHasNoErrors();
        $this->actingAs($admin)->put(route('bo.products.achat.define', $lot->id), ['prix' => 500])->assertSessionHasNoErrors();
        $this->actingAs($admin)->delete(route('bo.media.destroy', $lot->media()->first()->id))->assertSessionHasNoErrors();

        $this->assertSame(1, $lot->media()->count());
        $this->assertSame('500.00', ProductAchat::where('produit_id', $lot->id)->value('prix'));
    }

    public function test_a_lot_in_auction_or_closed_cannot_be_edited(): void
    {
        Storage::fake(config('caudexbid.media.disk'));
        $admin = $this->member('A');

        foreach ([[-1, ProductStatus::Active, 'Son enchère a commencé'], [-200, ProductStatus::Awarded, 'Son enchère est terminée'], [-300, ProductStatus::Unsold, 'Son enchère est terminée']] as [$hours, $statut, $reason]) {
            $lot = $this->lot($hours, $statut);
            $media = $lot->media()->first();

            $this->actingAs($admin)->get(route('bo.products.show', $lot->id))->assertOk()
                ->assertSee('Lot non modifiable')->assertSee($reason)
                ->assertDontSee('Téléverser')->assertDontSee(route('bo.media.destroy', $media->id), false)
                ->assertDontSee(route('bo.products.achat.define', $lot->id), false);

            // Envoi forcé : refusé par le serveur.
            $this->actingAs($admin)->post(route('bo.products.media.store', $lot->id), $this->photo())->assertSessionHasErrors('business');
            $this->actingAs($admin)->delete(route('bo.media.destroy', $media->id))->assertSessionHasErrors('business');
            $this->actingAs($admin)->put(route('bo.products.achat.define', $lot->id), ['prix' => 500])->assertSessionHasErrors('business');

            $this->assertSame([$media->id], $lot->media()->pluck('id')->all());
            $this->assertFalse(ProductAchat::where('produit_id', $lot->id)->exists());
        }
    }
}
