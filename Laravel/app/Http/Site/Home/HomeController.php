<?php

namespace App\Http\Site\Home;

use App\Http\Site\_Shared\MemberShell;
use App\Http\Controllers\Controller;
use App\Domain\Product\Repository\ProductRepository;
use App\Http\_Shared\ProductCardViewModel;
use App\Domain\Product\_ProductMedia\Repository\ProductMediaRepository;
use App\Domain\User\_UserAuth\Actions\ListMembers\ListMembersAction;
use App\Domain\User\_UserAuth\Models\UserAuth;
use App\_Shared\Support\MemberDirectory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * « / » :
 * - visiteur : bandeau défilant et 20 photos de présentation maximum, sans aucune information sur les plantes ;
 * - membre connecté : menu membre + lots de la session en cours (photo 1 et résumé) + liste des membres premium ;
 *   le membre général (G) voit la liste mais n'ouvre pas la fiche d'un lot (UserAuth::canViewLotDetail).
 */
class HomeController extends Controller
{
    public function __invoke(
        Request $request,
        MemberShell $shell,
        ProductMediaRepository $media,
        ProductRepository $products,
        ListMembersAction $members,
    ): View {
        $current = $shell->currentSession();

        /** @var UserAuth|null $user */
        $user = $request->user();

        if (! $user) {
            return view('home::home', [
                'photos' => $media->showcase(config('caudexbid.media.showcase_max'))->map->url(),
                'ticker' => $shell->ticker($current),
            ]);
        }

        $items = $current ? $products->forSession($current->id) : collect();
        $directory = MemberDirectory::load($members, $items->map->adjudicataireId());

        return view('home::member', [
            ...$shell->data($user, $current),
            'session' => $current?->titre,
            // Membre général : la liste seulement, sans accès à la fiche des lots.
            'detail_visible' => $user->canViewLotDetail(),
            'products' => ProductCardViewModel::collection($items, fn ($p) => new ProductCardViewModel($p, $user, $directory))->toArray(),
        ]);
    }

    public function locale(Request $request, string $locale): RedirectResponse
    {
        $request->session()->put('locale', $locale);

        // Retour à la page d'origine (site ou back office), l'accueil à défaut.
        return redirect()->back(fallback: route('site.home'));
    }
}
