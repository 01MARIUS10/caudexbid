# caudexbid — API Laravel

Site d'enchères de plantes à date butoir. Schéma : `../BDD/minimal.dbml`.

## Lancer avec Docker (depuis le dossier parent)

```bash
cd ..
docker compose up -d --build
docker compose exec app php artisan migrate:fresh --seed
```

- Back office : http://localhost:8088/backoffice (compte `admin` / `password`)
- API : http://localhost:8088/api (port modifiable via `APP_PORT`)
- Après une modification des vues ou du CSS : `npm run build` (Tailwind 4 + Vite)
- MySQL : localhost:3307 — base / user / mot de passe `caudexbid`
- Le service `scheduler` lance `php artisan auctions:close` chaque minute (clôture des lots).

Comptes de démo (mot de passe `password`) : `admin` (A), `andy88` / `mika_p` (P),
`kenji` / `lina` / `minho` (M), `chen` / `hiro` / `sora` (G).

## Tests

```bash
php artisan test                      # toute la suite
php artisan test tests/Feature/Message # un module
```

- Base dédiée **`caudexbid_test`** (MySQL, même serveur) : vidée et recréée à chaque lancement (`RefreshDatabase`).
  Elle est imposée par `phpunit.xml` (`force="true"`) ; la base de production n'est jamais utilisée.
- Garde-fou (`tests/TestCase.php`) : les tests refusent de démarrer si la base ne se termine pas par `_test`
  (cas d'une configuration en cache : faire `php artisan config:clear`).
- Les tests créent leurs propres membres (`tests/Concerns/CreatesMembers.php` : `$this->member('P')`,
  `$this->member('M', parrain: $premium)`), sans dépendre des comptes de démonstration.
- Création de la base (une fois, en root MySQL) :
  `CREATE DATABASE caudexbid_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`
  `GRANT ALL PRIVILEGES ON caudexbid_test.* TO 'caudexbid'@'localhost';`

## Architecture

Deux familles de code : **Domain** (ce qui *fait* : logique métier, partagée par toutes les entrées)
et **Http** (ce qui *demande* : les portes d'entrée).

```
app/
  Domain/                       logique métier pure
    User/      _UserAuth, _UserProfil, _UserGrad
    Product/   (cœur : lots, sessions, propriétaires, documents)
               _ProductMedia, _ProductBid, _ProductAchat, _ProductPlant
    Message/
  Http/                         portes d'entrée : controllers, routes, vues, ViewModels
    Api/                        API JSON (/api)            — {Ecran}/ + _Shared/
    Site/                       site public (/)            — {Ecran}/ + _Shared/
    Backoffice/                 back office (/backoffice)
      Admin/                    un dossier par entrée du menu de gauche :
        Dashboard/  Auction/  LotAndPlant/  Member/  Messaging/  SessionReport/
        _Shared/                ViewModels communs à plusieurs entrées du menu
      Premium/                  back office des membres premium (/backoffice/premium, grade P) :
        Auction/  Member/       enchères en lecture seule ; membres (création, G <-> M)
      _Shared/                  ViewModels communs aux back offices Admin et Premium
    _Shared/                    ViewModels communs à plusieurs entrées (API, site, back office)
    Middleware/                 EnsureGrade (« grade: »), SetLocale
  _Shared/                      exceptions, helpers, classe de base ViewModel
```

Chaque (sous-)domaine — les sous-domaines sont préfixés par `_` :

```
Domain/{Domaine}/
  Actions/{Action}/   XxxInput, XxxValidation, XxxAction
  Repository/         accès aux données
  Models/             modèles Eloquent + Enums
```

- `XxxInput` — objet immuable des données d'entrée ;
- `XxxValidation` — règles de validation + droits, construit l'Input ;
- `XxxAction` — logique métier (`execute(XxxInput)`).

Chaque écran de `Http` est un seul dossier, sans sous-dossier : `XxxController.php`, `routes.php`, ses vues `*.blade.php`
et, si besoin, ses ViewModels.
Un ViewModel (mise en forme pour l'affichage) est rangé au plus près de ceux qui l'utilisent : dans l'écran,
puis dans l'entrée du menu, puis dans `_Shared/` du point d'entrée, puis dans `Http/_Shared/`.

Routes : `routes/web.php` charge `app/Http/{Site,Backoffice,Api}/route.php`, qui chargent les `routes.php` de chaque écran.

`App\Providers\ModuleServiceProvider` enregistre les vues de chaque écran (namespace = nom du dossier de l'écran,
préfixé `admin-` / `premium-` pour le back office : `admin-session::index`, `product::show`), les composants propres
à un écran (`Dashboard/stat.blade.php` → `<x-admin-dashboard::stat />`) et les alias de middlewares.
Les composants Blade partagés (`x-bo.*`, `x-site.*`) sont dans `resources/views/components`.

Règles métier paramétrables : `config/caudexbid.php` (48 h, soft close, médias, répartition 30/30/40).

Droits par grade : chaque route déclare sa combinaison de grades, par exemple
`Route::middleware(['auth', EnsureGrade::for(GradeCode::Premium, GradeCode::Admin)])`
(`Http/Middleware/EnsureGrade` + `Domain/User/_UserGrad/Models/Enums/GradeCode`).
Connexion au back office : `BackOfficeLoginAction::ALLOWED_GRADES` (aujourd'hui : admin).
