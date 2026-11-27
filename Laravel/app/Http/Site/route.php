<?php

/*
|--------------------------------------------------------------------------
| Site (pages publiques + connexion commune à tous les membres)
|--------------------------------------------------------------------------
| Regroupe les routes de chaque dossier ({Route}/routes.php).
*/
require __DIR__.'/Auth/routes.php';
require __DIR__.'/Home/routes.php';
require __DIR__.'/Product/routes.php';
require __DIR__.'/Bid/routes.php';
require __DIR__.'/Message/routes.php';
require __DIR__.'/Profile/routes.php';
