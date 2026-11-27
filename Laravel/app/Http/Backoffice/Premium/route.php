<?php

use App\Domain\User\_UserGrad\Models\Enums\GradeCode;
use App\Http\Middleware\EnsureGrade;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Back office des membres premium (/backoffice/premium, noms « bo.premium. »)
|--------------------------------------------------------------------------
| Réservé au grade P. Même organisation que Admin : un dossier par entrée du menu de gauche
| (resources/views/components/bo/layout.blade.php), vues à côté du controller (namespace « premium-{dossier} »).
|
| Enchères (lecture seule) : sessions, lots, historique des enchères. Jamais les plafonds des enchères
| automatiques ; prix et enchères d'un lot publiés 48 h avant sa clôture, comme sur le site.
| Membres : tous les membres (coordonnées : filleuls et demandeurs seulement), création, changement G <-> M.
*/
Route::middleware(['auth', EnsureGrade::for(GradeCode::Premium)])->prefix('premium')->name('premium.')->group(function () {
    Route::get('/', fn () => redirect()->route('bo.premium.sessions.index'))->name('home');

    // Enchères : sessions, lots, historique des enchères
    require __DIR__.'/Auction/Session/routes.php';
    require __DIR__.'/Auction/Product/routes.php';
    require __DIR__.'/Auction/Bid/routes.php';

    // Membres : liste, fiche, création, changement de grade G <-> M
    require __DIR__.'/Member/routes.php';
});
