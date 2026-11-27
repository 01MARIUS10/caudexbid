<?php

/*
|--------------------------------------------------------------------------
| Back office administrateur
|--------------------------------------------------------------------------
| Un dossier par entrée du menu de gauche (resources/views/components/bo/layout.blade.php) ;
| dans un dossier à plusieurs écrans, un sous-dossier par écran ({Page}/routes.php).
*/

// Tableau de bord
require __DIR__.'/Dashboard/routes.php';

// Enchères : sessions des enchères, historique des enchères
require __DIR__.'/Auction/Session/routes.php';
require __DIR__.'/Auction/Bid/routes.php';

// Lots & plantes : plantes, lots en vente (+ médias, prix d'achat immédiat), propriétaires
require __DIR__.'/LotAndPlant/Plant/routes.php';
require __DIR__.'/LotAndPlant/Product/routes.php';
require __DIR__.'/LotAndPlant/Media/routes.php';
require __DIR__.'/LotAndPlant/Achat/routes.php';
require __DIR__.'/LotAndPlant/Owner/routes.php';

// Membres : liste (+ profil, préférences), barème et changement de grade
require __DIR__.'/Member/Member/routes.php';
require __DIR__.'/Member/Profil/routes.php';
require __DIR__.'/Member/Grade/routes.php';

// Messagerie
require __DIR__.'/Messaging/routes.php';

// Rapports par session
require __DIR__.'/SessionReport/routes.php';
