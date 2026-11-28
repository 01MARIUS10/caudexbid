# User stories — Membre général (G) — Site public

> **Grade G** (barème 0) : *consultation seule*. C'est le grade créé à l'inscription.
> Le membre général voit **la liste** des lots de la session, mais **ni leur fiche ni aucune action** (enchère,
> achat immédiat) ; il demande le statut de membre régulier (M) à un membre premium.
>
> ⚠ Règle décidée le 27/11/2026, **plus stricte que le cahier des charges** (qui laisse le général voir la fiche
> d'un lot, avec un bouton « Enchérir » non cliquable) : à faire valider par le client.
>
> Sources : cahier des charges (`Doc-client/document1.pdf` : « Spécifications du système d'enchères » §1-3,
> « Cahier des charges de développement » §1-4, §6, « Ajouts »), maquettes `2.jpeg`, `3.jpeg`.
>
> Statut (vérifié dans le code au 27/11/2026) : ✅ fait · 🟡 partiel · ⬜ à faire · ❓ à décider

---

## 1. Avant l'inscription (visiteur)

### US-SITE-G-01 — Découvrir le site sans compte ✅
**En tant que** visiteur, **je veux** voir des photos de plantes **afin de** donner envie de m'inscrire, sans dévoiler les lots.
- L'écran initial affiche **au maximum 20 photos représentatives**, **sans aucune information sur la plante**.
- Le bandeau défilant affiche : date de clôture / temps restant / date de la prochaine enchère.
- Liens sous la grille : *Politique de fonctionnement*, *Informations sur l'exploitant*.
- Réf. : CdC §1 · `Http/Site/Home/home.blade.php`, `config/caudexbid.php` (`media.showcase_max`).

### US-SITE-G-02 — Connaître l'exploitant ✅ / politique 🟡
**En tant que** visiteur, **je veux** savoir qui exploite le site **afin de** pouvoir le contacter.
- Informations sur l'exploitant : **nom du site et adresse e-mail uniquement, jamais de téléphone**. ✅
- 🟡 « Politique de fonctionnement » : titre affiché dans le pied de page, mais **pas encore de page de contenu**.
- Réf. : CdC §1 · `resources/views/components/site/footer.blade.php`.

### US-SITE-G-03 — Choisir ma langue ✅
**En tant que** visiteur ou membre, **je veux** lire le site dans ma langue.
- Langues demandées : anglais, japonais, chinois, coréen (le français a été ajouté).
- Le choix est mémorisé pendant la session.
- Réf. : CdC §1 · `Http/Middleware/SetLocale.php`, `lang/{en,ja,zh,ko,fr}`.

### US-SITE-G-04 — M'inscrire ✅
**En tant que** visiteur, **je veux** créer un compte **afin de** accéder aux lots.
- Champs : identifiant\*, mot de passe\*, coordonnées\*, **identifiant du parrain\*** (doit être un membre premium),
  **nationalité** : Chine / Japon / Corée / Madagascar / Autre.
- L'inscription crée un compte de **grade G**.
- Site : page `/inscription` (bouton « Créer un compte » sur l'accueil, lien sur `/login`), traduite dans les 5 langues ;
  après l'inscription, le membre est connecté et arrive sur l'écran membre avec un message de bienvenue.
- API : `POST /api/auth/register`.
- Réf. : CdC §1, §6, « Ajouts » · `Domain/User/_UserAuth/Actions/Register` · `Http/Site/Auth/register.blade.php`
  · `tests/Feature/Auth/RegisterTest.php`.

## 2. Compte

### US-SITE-G-05 — Me connecter / me déconnecter ✅
**En tant que** membre général, **je veux** me connecter avec mon identifiant et mon mot de passe.
- Après connexion : écran membre ; déconnexion depuis le menu.
- Réf. : CdC §1 · `Http/Site/Auth`.

### US-SITE-G-06 — Voir mon identifiant et mon grade ✅
- En-tête : identifiant + grade, ex. `chen ⓖ` (G = général).
- Le bandeau défilant reste affiché.
- Réf. : CdC §2 · `resources/views/components/site/member-layout.blade.php`.

### US-SITE-G-07 — Modifier mes informations personnelles ✅
**En tant que** membre général, **je veux** corriger mes coordonnées.
- Ouverture : clic sur **la carte du membre** (identifiant + grade, crayon) en haut du menu, au-dessus de
  « Enchères de cette session » ; il n'y a plus d'entrée de menu dédiée. Écran `/profil`.
- Modifiables : nom (facultatif), téléphone, adresse, pays (facultatif), nationalité.
- Affichés sans être modifiables : identifiant, e-mail, grade, parrain (« Aucun » s'il n'y en a pas).
- Les préférences (fuseau horaire, alertes) ne sont pas sur cet écran : elles ne sont encore utilisées nulle part.
- Mêmes règles pour M, P et A. API : `GET/PATCH /api/me/profil`.
- Réf. : CdC §2 (menu « Modification des informations personnelles ») · `Http/Site/Profile` ·
  tests `tests/Feature/Profile/ProfileTest.php`.

## 3. Consulter les enchères

### US-SITE-G-08 — Voir la liste des lots de la session ✅
**En tant que** membre général, **je veux** voir les lots de la session en cours **afin de** savoir ce qui est mis en vente.
- Carte : photo 1, nom, taille (description 1), temps restant.
- Les cartes **ne sont pas cliquables** pour le grade G ; un bandeau au-dessus de la liste explique que le détail
  est réservé aux membres réguliers et premium et invite à demander le statut à un premium (liste en bas de page).
- Le **prix actuel** et le **nombre d'enchérisseurs** ne sont pas publiés avant les **48 h** précédant la clôture
  (le prix n'est jamais écrit sur la carte : un petit cactus le « garde »).
- Lot **SOLD** : seuls le numéro de produit et **SOLD** en rouge et gras.
- Réf. : CdC §2 (carte résumée) · `Http/Site/Home/member.blade.php`, `components/site/product-card.blade.php`.

### US-SITE-G-09 — Ne pas accéder à la fiche d'un lot ✅
**En tant que** membre général, **je ne vois pas** la fiche d'un lot (photos P2-P4 et vidéo, descriptions, prix, écran d'enchère).
- Ouvrir directement `/products/{id}` ou `/products/{id}/bid` **renvoie à la liste**, avec le message
  « le détail des lots est réservé aux membres réguliers et premium… » (5 langues).
- API : `GET /api/products/{id}` répond **403** ; la liste `GET /api/products` reste autorisée.
- La fiche elle-même est décrite pour le membre régulier : `user-stories-M.md`, US-SITE-M-00.
- Réf. : règle décidée le 27/11/2026 (le CdC §3 prévoyait la fiche) · `UserAuth::canViewLotDetail()`,
  `Http/Site/Product/ProductController.php`, `Http/Site/Bid/BidController.php`, `Http/Api/Product/ProductController.php`.

### US-SITE-G-10 — Ne pas pouvoir enchérir ni acheter ✅
**En tant que** membre général, **je ne peux pas** enchérir ni acheter immédiatement.
- Aucun bouton « Enchérir » ne m'est proposé (pas d'accès à la fiche, voir G-09).
- Un envoi forcé (enchère, achat immédiat) est refusé par le serveur avec un message.
- Réf. : Spécifications §3 « Admissibilité », CdC §6 ·
  `Domain/Product/_ProductBid/Actions/PlaceBid/PlaceBidValidation.php`, `Domain/Product/_ProductAchat/Actions/BuyNow/BuyNowValidation.php`.

## 4. Devenir membre régulier

### US-SITE-G-11 — Demander le statut de membre régulier ✅
**En tant que** membre général, **je veux** écrire à un membre premium **afin de** devenir membre régulier (M).
- « Envoyer un message (demande de statut de membre régulier, enregistrement…) » : un clic sur un premium de la liste
  (pied de page) ouvre « Écrire un message » avec **ce premium** et l'objet **« Demande de statut de membre régulier »** présélectionnés.
- Objets proposés au membre général : message, demande de statut de membre régulier, enregistrement.
- La demande de statut ne peut être envoyée **que par un G** et **qu'à un premium** (sinon refus explicite).
- Le premium qui accepte la demande devient mon **parrain** (si je n'en ai pas).
- Réf. : CdC §2, §6 · `Http/Site/Message` · `Domain/Message/Actions/SendMessage`.

### US-SITE-G-12 — Écrire, lire mes messages reçus et envoyés ✅
- Règle (décidée le 27/11/2026) : **G et M n'écrivent qu'aux membres premium ; P et A écrivent à tous les membres** (jamais à soi-même). Le formulaire ne propose que les premium ; un envoi forcé à un autre membre est refusé (site et API : 403).
- « Messages reçus » (nombre de non lus dans le menu, point vert sur les non lus) et « Messages envoyés ».
- Ouvrir un message reçu le **marque lu** ; « Répondre » n'apparaît que si je peux écrire à l'expéditeur
  (ex. pas de réponse à une notification de l'administrateur).
- Un message n'est visible que par son expéditeur et son destinataire (sinon 404).
- Réf. : CdC §2, §7 « Table Message » · `Http/Site/Message`, `UserAuth::canMessage()` · API `/api/messages/*`.

## 5. Documents

### US-SITE-G-13 — Consulter la liste des lots par session ⬜ (site) / ✅ (API)
- Document 1 (date, plante, lot, description 1, prix de vente existant, prix de base, prix d'achat immédiat) : **autorisé au grade G**.
- Documents 2 à 5 : **refusés** au grade G ✅.
- Affichage écran + impression A4 paysage.
- Réf. : « Ajouts » (autorisations par document) · API `GET /api/documents/{numero}`.

## 6. Ce que le membre général ne voit pas
- La fiche des lots et l'écran d'enchère (US-SITE-G-09) ✅.
- Le back office (voir `Http/Backoffice/Admin/user-stories-G.md`).
