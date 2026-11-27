<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Les trois points d'entrée : un dossier de routes chacun
|--------------------------------------------------------------------------
| Http/Site        site public + connexion commune (/login, /logout)
| Http/Backoffice  back office (/backoffice, noms « bo. »)
| Http/Api         API JSON (/api) : middleware « api » (sans session ni CSRF) à la place du groupe « web »
*/
Route::name('site.')->group(app_path('Http/Site/route.php'));
Route::prefix('backoffice')->name('bo.')->middleware(\App\Http\Middleware\SetLocale::ALIAS)->group(app_path('Http/Backoffice/route.php'));
Route::prefix('api')->name('api.')->middleware('api')->withoutMiddleware('web')->group(app_path('Http/Api/route.php'));

/*
|--------------------------------------------------------------------------
| Documentation de l'API (Swagger UI) — /docs
|--------------------------------------------------------------------------
| Spécification : resources/openapi/openapi.yaml (à mettre à jour avec les routes API).
| Désactivable avec API_DOCS_ENABLED=false.
*/

if (config('caudexbid.api_docs')) {
    Route::prefix('docs')->name('docs.')->group(function () {
        Route::get('/', fn () => view('docs.swagger'))->name('ui');
        Route::get('openapi.yaml', fn () => response()->file(
            resource_path('openapi/openapi.yaml'),
            ['Content-Type' => 'application/yaml; charset=utf-8'],
        ))->name('spec');
    });
}
