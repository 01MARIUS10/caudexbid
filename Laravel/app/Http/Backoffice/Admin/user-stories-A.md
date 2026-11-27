# User stories — Administrateur (A) — Back office administrateur

> **Grade A** (barème 8) : *administrateur du système*, c'est-à-dire l'**exploitant**. Il prépare les sessions et les lots,
> gère les membres et leurs grades, suit les enchères, procède aux règlements et produit les documents.
> Une section par entrée du menu de gauche (= un dossier de `Http/Backoffice/Admin`).
>
> Sources : `Doc-client/document1.pdf` (Spécifications §1-3, Cahier des charges §5-7, « Ajouts »).
> Statut (vérifié dans le code au 27/11/2026) : ✅ fait · 🟡 partiel · ⬜ à faire · ❓ à décider

---

## Accès

### US-BOA-A-01 — Entrer dans le back office ✅
**En tant qu'**administrateur, **je veux** accéder au back office depuis le site **afin de** gérer les enchères.
- Même connexion que le site ; bouton « Back office » visible pour A seulement ; toutes les routes exigent le grade A
  (vérifié : 403 pour G, M et P sur les 33 routes).
- « Revenir sur le site » toujours présent dans la colonne de gauche ; langue tout en bas.
- Réf. : `Http/Backoffice/Admin/route.php`, `resources/views/components/bo/layout.blade.php`.

## Tableau de bord (`Dashboard/`)

### US-BOA-A-02 — Avoir une vue d'ensemble ✅
- Membres par grade, lots en vente, adjugés non réglés (dont achats immédiats), messages non lus, session en cours.
- Bouton « Lancer la clôture des enchères » (en plus de la clôture automatique chaque minute).

## Enchères (`Auction/`)

### US-BOA-A-03 — Créer une session d'enchères ✅ / 🟡
**En tant qu'**administrateur, **je veux** programmer la session du mois **afin de** mettre des lots en vente.
- Durée **3 à 5 jours** (imposée) ; clôture conseillée le **dimanche 20h-22h KST** (indicatif).
- 🟡 « **Une seule session par mois** » n'est pas vérifié : deux sessions du même mois peuvent être créées.
- Dates saisies en heure coréenne (KST), stockées en UTC.
- Réf. : Spécifications §1, §3 « Période d'enchères », « Heure de clôture » · `Auction/Session`.

### US-BOA-A-04 — Modifier le créneau d'une session (début et clôture) ✅
- Bouton « Modifier le créneau » sur une session programmée ou ouverte (remplace « Modifier la clôture », 27/11/2026).
- **Début** : modifiable tant que la session n'a pas commencé ; un début mis à maintenant (ou avant) ouvre la
  session tout de suite. Session commencée : le début est figé, seule la clôture change.
- **Clôture** : dans le futur et **après le début** (refus sinon). La durée 3-5 jours est indiquée, pas imposée.
- Les lots encore en vente (brouillon, actif) prennent le nouveau créneau, en gardant leurs prolongations
  soft close ; les lots vendus, adjugés ou invendus ne bougent pas.
- La liste signale une session dont la clôture est avant le début (« aucune enchère possible »).
- Réf. : `Domain/Product/Actions/UpdateAuctionSessionSchedule` · tests `tests/Feature/Backoffice/SessionScheduleTest.php`.

### US-BOA-A-05 — Clôturer les enchères ✅
- Automatique (planificateur, chaque minute) ou manuel : lot avec enchère → **adjugé**, sans enchère → **invendu** ;
  notification à l'adjudicataire et à son parrain ; session clôturée quand tous ses lots le sont.
- Réf. : `Domain/Product/Actions/CloseExpiredAuctions`, commande `auctions:close`.

### US-BOA-A-06 — Consulter l'historique des enchères ✅
- Toutes les enchères (manuelles et automatiques Proxy bid), filtrables par session et par membre ; détail par lot (enchères + plafonds).
- Réf. : `Auction/Bid`, `LotAndPlant/Product` (fiche lot).

### US-BOA-A-07 — Remettre en vente les invendus 🟡
- Commande `auctions:relist` : recopie les lots non vendus de la session précédente dans la session actuelle.
- 🟡 Pas de bouton dans le back office (console uniquement).

## Lots & plantes (`LotAndPlant/`)

### US-BOA-A-08 — Gérer la collection de plantes ✅
- Liste, ajout (nom unique, genre), image de la plante ; base des nouveaux lots.

### US-BOA-A-09 — Gérer les propriétaires des plantes ✅
- Liste et ajout ; chaque lot a un propriétaire (pour la répartition).

### US-BOA-A-10 — Créer un lot ✅
- Catégorie (plante), numéro de lot (saisi, unique), nom, descriptions 1-3, tailles (diamètre, circonférence, hauteur),
  prix de vente existant, prix de départ, pas d'enchère ; dates reprises de la session.
- Réf. : CdC §7 « Table Produit ».

### US-BOA-A-11 — Ajouter photos et vidéo d'un lot ✅ / 🟡
- **4 photos maximum** (positions 1-4, avec une vue : face / côté / arrière) et **1 vidéo** courte (≈ 15 s ; limite 20 s).
- 🟡 La règle « 1 vue de face, 2 de côté, 1 arrière » n'est pas imposée (chaque photo a juste une vue).
- Réf. : Spécifications §3 « Contenu multimédia », « Politique des médias visuels ».

### US-BOA-A-12 — Définir le prix d'achat immédiat ✅
- Par lot ; publié aux membres seulement dans les 48 dernières heures.

### US-BOA-A-12b — Lot figé dès le début de son enchère ✅
- Photos, vidéo (ajout, remplacement, suppression, « écran d'accueil ») et prix d'achat immédiat : modifiables
  **seulement avant le début de l'enchère** du lot (brouillon, ou en vente dans une session pas encore ouverte).
- Pendant l'enchère et après la clôture (adjugé, SOLD, invendu) : la fiche affiche « Lot non modifiable » et
  n'offre plus ces formulaires ; un envoi forcé (back office ou API) est refusé. « Marquer comme réglé » reste possible.
- Règle décidée le 27/11/2026 (demande client) · `Product::isEditable()` · tests `tests/Feature/Backoffice/ProductLockTest.php`.

### US-BOA-A-13 — Suivre et filtrer les lots ✅
- Liste par session, statut (brouillon, en vente, SOLD, adjugé, invendu), recherche lot / nom, plante.

### US-BOA-A-14 — Marquer un lot comme réglé ✅ / ⬜ (archive)
**En tant qu'**exploitant, **je veux** clore un lot payé **afin de** procéder au règlement financier (propriétaire, premium, exploitant).
- Lot adjugé ou SOLD uniquement ; ses données et médias sont **supprimés** des tables « Produit » et « Informations d'enchère ». ✅
- ⬜ **Écart avec le cahier des charges** : la table « Informations d'adjudication » (adjudicataire, date, prix,
  prix de vente existant, parts propriétaire / premium / exploitant, photo 1), **à conserver pour les statistiques**,
  n'existe pas : ces informations sont perdues au règlement.
- Réf. : CdC §5, §7 « Règles de conservation » · `Domain/Product/Actions/SettleProduct`.

## Membres (`Member/`)

### US-BOA-A-15 — Lister et rechercher les membres ✅
- Triés par grade **A, P, M, G** puis identifiant ; filtre par grade ; recherche identifiant / e-mail / nom.

### US-BOA-A-16 — Créer un membre ✅
- Identifiant, e-mail, mot de passe, coordonnées, nationalité, grade, parrain.

### US-BOA-A-17 — Modifier le profil et les préférences d'un membre ✅

### US-BOA-A-18 — Changer le grade d'un membre ✅
- L'administrateur peut attribuer tout grade, en particulier **désigner un membre premium** parmi les inscrits.
- Historique des changements (qui, quand, ancien → nouveau).
- M → G impossible tant que le membre a une adjudication non soldée.
- Réf. : CdC §6.

### US-BOA-A-19 — Retirer le statut premium après des refus répétés 🟡
- Au **3ᵉ refus** de livraison, l'exploitant peut retirer le statut premium (avec l'accord du propriétaire) :
  ✅ possible par changement de grade ; ⬜ aucun compteur de refus dans le système.
- Réf. : CdC §5.

### US-BOA-A-20 — Consulter le barème des grades ✅
- G 0 consultation seule · M 3 attribué par un premium · P 5 peut attribuer M · A 8 administrateur.

## Messagerie (`Messaging/`)

### US-BOA-A-21 — Lire et envoyer des messages ✅
- Tous les messages, filtrables par membre ; envoi à un membre ; marquer comme lu.
- Les notifications d'adjudication partent au nom du compte administrateur.

## Rapports par session (`SessionReport/`)

### US-BOA-A-22 — Produire les documents de session ✅
**En tant qu'**exploitant, **je veux** les documents d'une session, à l'écran et **imprimables en A4 paysage**.
1. Liste des lots par session.
2. Résultat des adjudications.
3. Enchères en cours.
4. Répartition (part premium, exploitant, propriétaire, dividende total du propriétaire).
5. Adjudications par membre premium.
- Administrateur : **toutes les données**.
- Réf. : « Ajouts » · `SessionReport/`.

## Hors back office aujourd'hui
- ❓ Suivi de l'acompte (30 % sous 3 jours) et du solde, avant le règlement financier (CdC §5).
- ⬜ Données historiques : le cahier des charges ne garde **que les adjudications** (avec une seule photo) ;
  rien n'est encore archivé (voir US-BOA-A-14).
