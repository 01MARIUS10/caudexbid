<?php

namespace Tests\Feature\Backoffice;

use App\_Shared\Support\Money;
use App\Domain\Message\Models\Message;
use App\Domain\Product\_ProductBid\Models\ProductBid;
use App\Domain\Product\_ProductBid\Models\ProductProxyPlafondBid;
use App\Domain\Product\Models\Enums\ProductStatus;
use App\Domain\Product\Models\Product;
use App\Domain\Product\Models\ProductAuctionSession;
use App\Domain\Product\Models\ProductOwner;
use App\Domain\User\_UserAuth\Models\UserAuth;
use App\Domain\User\_UserProfil\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

/**
 * Back office premium (/backoffice/premium, grade P) :
 * - enchères en lecture seule, sans brouillons ni plafonds ; prix et enchères publiés 48 h avant la clôture ;
 * - membres : tous visibles, coordonnées des filleuls et demandeurs seulement, création G/M, changement G <-> M.
 */
class PremiumBackofficeTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    private const PAGES = ['bo.premium.sessions.index', 'bo.premium.products.index', 'bo.premium.bids.index', 'bo.premium.members.index', 'bo.premium.members.create'];

    /** Lot en vente qui clôture dans $hours heures, avec une enchère de $bidder et le plafond secret de $bidder. */
    private function lot(int $hours, ?UserAuth $bidder = null, string $numero = '2612-01', ProductStatus $statut = ProductStatus::Active): Product
    {
        $session = ProductAuctionSession::firstOrCreate(['titre' => 'Session test'], ['debut_le' => now()->subDay(), 'cloture_le' => now()->addHours($hours), 'statut' => 'open']);
        $product = Product::create([
            'session_enchere_id' => $session->id, 'proprietaire_id' => ProductOwner::create(['nom' => 'Pépinière'])->id,
            'numero_lot' => $numero, 'nom' => 'Pachypodium '.$numero, 'prix_depart' => 100, 'pas_enchere' => 10,
            'prix_actuel' => $bidder ? 4321 : null, 'auteur_prix_actuel_id' => $bidder?->id, 'nb_encherisseurs' => $bidder ? 1 : 0,
            'debut_enchere_le' => now()->subDay(), 'cloture_prevue_le' => now()->addHours($hours), 'cloture_effective_le' => now()->addHours($hours),
            'statut' => $statut,
        ]);
        if ($bidder) {
            ProductBid::create(['produit_id' => $product->id, 'membre_id' => $bidder->id, 'montant' => 4321, 'pas_enchere' => 10, 'origine' => 'proxy']);
            ProductProxyPlafondBid::create(['produit_id' => $product->id, 'membre_id' => $bidder->id, 'plafond' => 98765, 'est_actif' => true]);
        }

        return $product;
    }

    private function statusRequest(UserAuth $from, UserAuth $premium): void
    {
        Message::create(['expediteur_id' => $from->id, 'destinataire_id' => $premium->id, 'memo' => 'Je souhaite devenir membre régulier', 'type' => 'regular_member_request', 'envoye_le' => now()]);
    }

    // --- Accès -------------------------------------------------------------------------------------------------

    public function test_the_premium_back_office_is_reserved_to_premium_members(): void
    {
        $this->get(route('bo.premium.members.index'))->assertRedirect(route('site.login'));

        $premium = $this->member('P');
        foreach (self::PAGES as $page) {
            $this->actingAs($premium)->get(route($page))->assertOk();
        }
        $this->actingAs($premium)->get(route('bo.premium.home'))->assertRedirect(route('bo.premium.sessions.index'));

        foreach (['G', 'M', 'A'] as $grade) {
            $other = $this->member($grade);
            foreach (self::PAGES as $page) {
                $this->actingAs($other)->get(route($page))->assertForbidden();
            }
            $this->actingAs($other)->post(route('bo.premium.members.store'), [])->assertForbidden();
        }
    }

    public function test_the_premium_still_has_no_access_to_the_admin_back_office(): void
    {
        $premium = $this->member('P');
        foreach (['bo.dashboard', 'bo.sessions.index', 'bo.products.index', 'bo.bids.index', 'bo.members.index'] as $page) {
            $this->actingAs($premium)->get(route($page))->assertForbidden();
        }
    }

    public function test_the_site_links_each_grade_to_its_own_back_office(): void
    {
        $this->actingAs($this->member('P'))->get(route('site.home'))->assertSee('href="'.route('bo.premium.home').'"', false);
        $this->actingAs($this->member('A'))->get(route('site.home'))->assertSee('href="'.route('bo.dashboard').'"', false);
        $this->actingAs($this->member('M'))->get(route('site.home'))->assertDontSee(__('home.backoffice'));
    }

    public function test_the_site_menu_has_no_grade_change_entry(): void
    {
        foreach (['G', 'M', 'P', 'A'] as $grade) {
            $this->actingAs($this->member($grade))->get(route('site.home'))->assertOk()->assertDontSee(__('member.nav.grade'));
        }
    }

    public function test_the_premium_menu_has_no_admin_entries(): void
    {
        $html = $this->actingAs($this->member('P'))->get(route('bo.premium.sessions.index'))->getContent();

        $this->assertStringContainsString('Back office premium', $html);
        $this->assertStringContainsString(route('bo.premium.members.index'), $html);
        $this->assertStringNotContainsString('Lancer la clôture', $html);
        $this->assertStringNotContainsString('href="'.route('bo.plants.index').'"', $html);

        // Le back office administrateur garde son menu.
        $this->actingAs($this->member('A'))->get(route('bo.sessions.index'))->assertOk()->assertSee('Lancer la clôture');
    }

    // --- Enchères (lecture seule) -----------------------------------------------------------------------------

    public function test_ceilings_are_never_shown_and_prices_wait_for_the_last_48_hours(): void
    {
        $premium = $this->member('P');
        $bidder = $this->member('M', 'kenji');
        $soon = $this->lot(24, $bidder, '2612-01');   // < 48 h : prix publiés
        $later = $this->lot(24 * 5, $bidder, '2612-02'); // > 48 h : prix cachés
        $price = Money::format(4321);
        $ceiling = Money::format(98765);

        $this->actingAs($premium)->get(route('bo.premium.products.show', $soon))->assertOk()
            ->assertSee($price)->assertSee('kenji')->assertDontSee($ceiling)->assertDontSee('Plafonds');
        $this->actingAs($premium)->get(route('bo.premium.products.show', $later))->assertOk()
            ->assertDontSee($price)->assertDontSee('kenji')->assertDontSee($ceiling)->assertSee('Publié 48 h avant la clôture');

        $list = $this->actingAs($premium)->get(route('bo.premium.products.index'))->assertOk();
        $list->assertSee('2612-01')->assertSee('2612-02')->assertSee('publié 48 h avant la clôture');

        $bids = $this->actingAs($premium)->get(route('bo.premium.bids.index'))->assertOk()->getContent();
        $this->assertStringContainsString(route('bo.premium.products.show', $soon), $bids);
        $this->assertStringNotContainsString(route('bo.premium.products.show', $later), $bids);
    }

    public function test_the_bid_history_can_be_filtered_by_lot_in_both_back_offices(): void
    {
        $bidder = $this->member('M');
        $first = $this->lot(24, $bidder, '2612-01');
        $second = $this->lot(24, $bidder, '2612-02');
        $later = $this->lot(24 * 5, $bidder, '2612-03'); // prix pas encore publiés
        $this->lot(24, null, '2612-04');                 // sans enchère : absent du filtre

        foreach ([['P', 'bo.premium.bids.index', 'bo.premium.products.show'], ['A', 'bo.bids.index', 'bo.products.show']] as [$grade, $list, $show]) {
            $user = $this->member($grade);
            $html = $this->actingAs($user)->get(route($list))->assertOk()->getContent();
            preg_match('#<select[^>]*name="lot".*?</select>#s', $html, $select);
            $this->assertStringContainsString('2612-01', $select[0]);
            $this->assertStringNotContainsString('2612-04', $select[0], 'lot sans enchère');
            $this->assertSame($grade === 'A', str_contains($select[0], '2612-03'), 'lot dont les prix ne sont pas publiés (premium)');

            $filtered = $this->actingAs($user)->get(route($list, ['lot' => $first->id]))->assertOk()->getContent();
            $this->assertStringContainsString('href="'.route($show, $first).'"', $filtered);
            $this->assertStringNotContainsString('href="'.route($show, $second).'"', $filtered);
        }

        // Premium : filtrer sur un lot dont les prix ne sont pas publiés ne montre rien.
        $this->actingAs($this->member('P'))->get(route('bo.premium.bids.index', ['lot' => $later->id]))->assertSee('Aucune enchère publiée.');
    }

    public function test_drafts_are_hidden_and_nothing_can_be_changed(): void
    {
        $premium = $this->member('P');
        $draft = $this->lot(24, null, '2612-09', ProductStatus::Draft);

        $this->actingAs($premium)->get(route('bo.premium.products.index'))->assertDontSee('2612-09');
        $this->actingAs($premium)->get(route('bo.premium.products.show', $draft))->assertNotFound();

        $session = $draft->session_enchere_id;
        $this->actingAs($premium)->get(route('bo.premium.sessions.index'))->assertOk()->assertSee('Session test')
            ->assertDontSee('Modifier la clôture')->assertDontSee('Nouvelle session');
        $this->actingAs($premium)->patch(route('bo.sessions.schedule', $session), ['nouveau_debut_le' => now()->addDay()->format('Y-m-d\TH:i'), 'nouvelle_cloture_le' => now()->addWeek()->format('Y-m-d\TH:i')])->assertForbidden();
    }

    // --- Membres -------------------------------------------------------------------------------------------------

    public function test_all_members_are_listed_but_contact_details_only_for_sponsored_members_and_requesters(): void
    {
        $premium = $this->member('P', 'mika');
        $filleul = $this->member('M', 'filleul', $premium);
        $requester = $this->member('G', 'demandeur');
        $stranger = $this->member('G', 'inconnu');
        $this->member('A', 'admin');
        $this->statusRequest($requester, $premium);

        $list = $this->actingAs($premium)->get(route('bo.premium.members.index'))->assertOk();
        foreach (['filleul', 'demandeur', 'inconnu', 'admin'] as $id) {
            $list->assertSee($id);
        }
        // Le nom (helper : identifiant avec majuscule) n'est affiché que pour les filleuls et demandeurs.
        $list->assertSee('Filleul')->assertSee('Demandeur')->assertDontSee('Inconnu');

        $this->actingAs($premium)->get(route('bo.premium.members.show', $filleul))->assertSee($filleul->email);
        $this->actingAs($premium)->get(route('bo.premium.members.show', $requester))->assertSee($requester->email)->assertSee('Je souhaite devenir membre régulier');
        $this->actingAs($premium)->get(route('bo.premium.members.show', $stranger))->assertOk()
            ->assertDontSee($stranger->email)->assertSee('Coordonnées visibles seulement');
    }

    public function test_search_uses_the_username_only_and_the_relation_filter_works(): void
    {
        $premium = $this->member('P');
        $filleul = $this->member('M', 'filleul', $premium);
        $requester = $this->member('G', 'demandeur');
        $this->member('G', 'inconnu');
        UserProfile::where('membre_id', $this->member('G', 'cache')->id)->update(['nom' => 'Zorglub']);
        $this->statusRequest($requester, $premium);
        $ids = fn (array $query) => preg_match_all('#/backoffice/premium/membres/(\d+)"#', $this->actingAs($premium)->get(route('bo.premium.members.index', $query))->getContent(), $m) ? array_map('intval', array_unique($m[1])) : [];

        $this->assertSame([], $ids(['q' => 'Zorglub']), 'pas de recherche sur le nom d\'un autre membre');
        $this->assertSame([], $ids(['q' => 'caudexbid.test']), 'pas de recherche sur l\'e-mail');
        $this->assertCount(1, $ids(['q' => 'inconnu']));
        $this->assertSame([$filleul->id], $ids(['lien' => 'filleuls']));
        $this->assertSame([$requester->id], $ids(['lien' => 'demandes']));
    }

    public function test_a_premium_creates_a_general_or_regular_member_and_becomes_their_sponsor(): void
    {
        $premium = $this->member('P');
        $other = $this->member('P');
        $form = ['email' => 'nouveau@caudexbid.test', 'password' => 'motdepasse8', 'nationalite' => 'japan', 'nom' => 'Sato'];

        $this->actingAs($premium)->post(route('bo.premium.members.store'), $form + ['identifiant' => 'nouveau', 'grade_code' => 'M', 'parrain_id' => $other->id])
            ->assertSessionHasNoErrors()->assertSessionHas('status');
        $created = UserAuth::where('identifiant', 'nouveau')->sole();
        $this->assertSame('M', $created->gradeCode()->value);
        $this->assertSame($premium->id, $created->profile->parrain_id, 'le parrain envoyé par le formulaire est ignoré');

        foreach (['P', 'A'] as $grade) {
            $this->actingAs($premium)->from(route('bo.premium.members.create'))
                ->post(route('bo.premium.members.store'), ['identifiant' => "refuse$grade", 'email' => "refuse$grade@caudexbid.test", 'grade_code' => $grade] + $form)
                ->assertSessionHasErrors('business');
        }
        $this->assertDatabaseMissing('user_auths', ['identifiant' => 'refuseP']);
        $this->assertDatabaseMissing('user_auths', ['identifiant' => 'refuseA']);
    }

    public function test_the_admin_can_still_create_members_with_any_grade(): void
    {
        $admin = $this->member('A');
        $premium = $this->member('P');

        $this->actingAs($admin)->post(route('bo.members.store'), [
            'identifiant' => 'parA', 'email' => 'para@caudexbid.test', 'password' => 'motdepasse8', 'nationalite' => 'other', 'grade_code' => 'P', 'parrain_id' => $premium->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame('P', UserAuth::where('identifiant', 'parA')->sole()->gradeCode()->value);
    }

    public function test_a_premium_promotes_a_requester_to_regular_and_can_set_a_sponsored_member_back_to_general(): void
    {
        $premium = $this->member('P');
        $requester = $this->member('G');
        $stranger = $this->member('G');
        $this->statusRequest($requester, $premium);

        // Demandeur : bouton proposé, passage G -> M, le premium devient parrain.
        $this->actingAs($premium)->get(route('bo.premium.members.show', $requester))->assertSee('Passer en membre régulier (M)');
        $this->actingAs($premium)->post(route('bo.premium.members.grade', $requester), ['grade_code' => 'M'])->assertSessionHas('status');
        $this->assertSame('M', $requester->fresh()->gradeCode()->value);
        $this->assertSame($premium->id, $requester->fresh()->profile->parrain_id);

        // Filleul : retour M -> G.
        $this->actingAs($premium)->get(route('bo.premium.members.show', $requester))->assertSee('Passer en membre général (G)');
        $this->actingAs($premium)->post(route('bo.premium.members.grade', $requester), ['grade_code' => 'G'])->assertSessionHas('status');
        $this->assertSame('G', $requester->fresh()->gradeCode()->value);

        // Sans demande ni parrainage : pas de bouton, et refus côté serveur.
        $this->actingAs($premium)->get(route('bo.premium.members.show', $stranger))->assertDontSee('Passer en');
        $this->actingAs($premium)->from(route('bo.premium.members.show', $stranger))
            ->post(route('bo.premium.members.grade', $stranger), ['grade_code' => 'M'])->assertSessionHasErrors('business');
        $this->assertSame('G', $stranger->fresh()->gradeCode()->value);

        // Jamais P ou A.
        $this->actingAs($premium)->from(route('bo.premium.members.show', $requester))
            ->post(route('bo.premium.members.grade', $requester), ['grade_code' => 'P'])->assertSessionHasErrors('business');
    }
}
