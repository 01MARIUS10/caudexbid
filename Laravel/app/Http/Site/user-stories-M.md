# User stories — Membre régulier (M) — Site public

> **Grade M** (barème 3) : *grade attribué par un membre premium*, qui devient son **parrain**.
> Le membre régulier peut **enchérir** et **acheter immédiatement**.
>
> Il fait tout ce que fait le membre général (connexion, langue, liste des lots, messages, informations personnelles :
> voir `user-stories-G.md`, US-SITE-G-03 à G-08 et G-12), **plus** ce qui suit — à commencer par **la fiche d'un lot**,
> que le général ne voit pas.
>
> Sources : `Doc-client/document1.pdf` (Spécifications §2-3, Cahier des charges §3-6, « Ajouts »), maquettes `2.jpeg`, `3.jpeg`.
> Statut (vérifié dans le code au 27/11/2026) : ✅ fait · 🟡 partiel · ⬜ à faire · ❓ à décider

---

## 0. Consulter un lot

### US-SITE-M-00 — Voir la fiche d'un lot ✅
**En tant que** membre régulier (comme P et A), **je veux** cliquer sur un lot de la liste **afin de** voir ses photos et sa description.
- Numéro de lot, nom, descriptions 1-3, tailles, temps restant.
- Médias dans l'ordre **photo 1, P2, P3, P4, V1**, agrandissables en plein écran.
- Prix actuel, prochaine enchère minimale, nombre d'enchérisseurs, prix d'achat immédiat : **seulement dans les 48 h**
  (ni affichés, ni présents dans le HTML avant).
- Bouton « Enchérir » (actif si l'enchère est ouverte, voir M-01).
- Réf. : CdC §3, maquette `2.jpeg` · `Http/Site/Product` · réservé à M, P, A : `UserAuth::canViewLotDetail()`.

## 1. Enchérir

### US-SITE-M-01 — Ouvrir l'écran d'enchère ✅
**En tant que** membre régulier, **je veux** cliquer sur « Enchérir » depuis le détail d'un lot **afin de** faire une offre.
- Le bouton est actif tant que l'enchère est ouverte ; sinon il est inactif avec la raison (pas encore ouverte / close).
- Écran : photo 1 agrandissable, numéro de lot, nom, prix actuel, montant de l'enchère, pas d'enchère,
  prix d'achat immédiat, case « Proxy bid » + plafond, case « Décider l'achat immédiat ».
- Réf. : CdC §4, maquette `3.jpeg` · `Http/Site/Bid`.

### US-SITE-M-02 — Proposer un montant ✅
**En tant que** membre régulier, **je veux** régler mon montant avec les flèches ˄ ˅ **afin de** enchérir sans erreur.
- Chaque clic monte ou descend d'**un pas d'enchère** ; le champ part de la prochaine enchère minimale.
- Le montant doit être **supérieur au prix actuel** (au moins la prochaine enchère minimale) **et suivre le pas** ;
  sinon un message d'erreur clair s'affiche et rien n'est enregistré.
- Après « Valider » : message « vous êtes le meilleur enchérisseur » ou « une enchère automatique est passée au-dessus ».
- Réf. : CdC §4 · `Domain/Product/_ProductBid/Actions/PlaceBid`.

### US-SITE-M-03 — Enchérir automatiquement jusqu'à un plafond (Proxy bid) ✅
**En tant que** membre régulier, **je veux** fixer une limite maximale **afin que** le système surenchérisse pour moi.
- Si « Proxy bid » est coché, **le plafond est obligatoire** (≥ montant).
- Le système augmente automatiquement l'offre **au minimum requis** pour dépasser l'adversaire, jusqu'à mon plafond.
  À plafond égal, le premier enregistré l'emporte.
- Meilleur enchérisseur : je ne surenchéris pas sur moi-même, je peux seulement **relever mon plafond**.
- Réf. : Spécifications §2 « Proxy Bidding System », CdC §4.

### US-SITE-M-04 — Bénéficier de la prolongation automatique (soft close) ✅
**En tant qu'**enchérisseur, **je veux** que la clôture soit prolongée si quelqu'un enchérit à la dernière minute **afin d'**avoir le temps de répondre.
- Enchère dans les **5 dernières minutes** → clôture **+5 min**, **6 fois maximum** (30 min au plus).
- Le temps restant affiché suit la prolongation ; un message le signale après mon enchère.
- Réf. : Spécifications §2 « Soft Close » · `config/caudexbid.php` (`soft_close`).

### US-SITE-M-05 — Acheter immédiatement ✅
**En tant que** membre régulier, **je veux** acheter un lot à son prix d'achat immédiat **afin de** ne pas attendre la clôture.
- Possible seulement quand le prix d'achat immédiat est publié (**48 dernières heures**) et le lot pas encore acheté.
- Cocher « Décider l'achat immédiat » ouvre une **confirmation** ; « Annuler » décoche la case.
- Après confirmation : l'enchère s'arrête, le lot passe **SOLD** (rouge, gras) ; plus aucune information publique
  sauf le numéro de produit. Le montant reste visible pour moi (l'acheteur).
- Réf. : Spécifications §2 « Achat immédiat », CdC §4 · `Domain/Product/_ProductAchat/Actions/BuyNow`.

## 2. Après la clôture

### US-SITE-M-06 — Être prévenu de mon adjudication ✅ (envoi) / ⬜ (lecture sur le site)
**En tant qu'**adjudicataire, **je veux** être informé que j'ai remporté un lot.
- Un message système est envoyé à l'adjudicataire **et à son parrain** (premium), lisible dans « Messages reçus ». ✅
- Réf. : Spécifications §3 « Notification d'adjudication » · `Domain/Product/Actions/NotifyAward`.

### US-SITE-M-07 — Suivre mes enchères non soldées ⬜ (site) / ✅ (API)
**En tant que** membre régulier, **je veux** voir mes lots adjugés ou achetés pas encore réglés, **avec leur montant**.
- Menu « Enchères non soldées » : uniquement **mes** lots.
- Réf. : CdC §2 · API `GET /api/products/unsettled`.

### US-SITE-M-08 — Régler et recevoir mon lot ❓
**En tant qu'**adjudicataire, **je veux** savoir comment payer et recevoir ma plante.
- Hors système aujourd'hui : **acompte de 30 %** du prix d'adjudication sous **3 jours** au membre premium
  (reversé à l'exploitant), puis **solde** après livraison, au membre premium.
- ❓ À décider : faut-il afficher ces étapes / échéances sur le site (et qui les enregistre) ?
- Réf. : CdC §5 « Règlement » (bas de page 4 du scan partiellement illisible).

### US-SITE-M-09 — Ne pas être rétrogradé tant qu'une adjudication n'est pas soldée ✅
- Mon parrain peut me repasser en G, **sauf** si j'ai une adjudication non soldée (refus explicite).
- Réf. : CdC §6 · `Domain/User/_UserGrad/Actions/ChangeGrade/ChangeGradeValidation.php`.

## 3. Messages

### US-SITE-M-11 — Écrire aux membres premium, lire mes messages ✅
- Règle (décidée le 27/11/2026) : **G et M n'écrivent qu'aux membres premium ; P et A écrivent à tous les membres** (jamais à soi-même).
- Comme le membre général : messages reçus / envoyés, lecture (marque lu), « Répondre » si l'expéditeur est premium.
- Je ne peux pas envoyer de « demande de statut » (réservée au grade G).
- Réf. : `Http/Site/Message` · `Domain/Message/Actions/SendMessage/SendMessageValidation.php`.

## 4. Documents

### US-SITE-M-10 — Consulter mes documents ⬜ (site) / ✅ (API)
- Document 1 (liste des lots) : oui.
- Document 2 (résultat des adjudications) et 3 (enchères en cours) : **mes propres données uniquement**.
- Documents 4 (répartition) et 5 (adjudications par premium) : refusés.
- Réf. : « Ajouts » (autorisations par document) · API `GET /api/documents/{numero}`.

## 5. Ce que le membre régulier ne voit pas
- Les prix avant les 48 h, même sur l'écran d'enchère (le champ montant est alors vide) ✅.
  ❓ Le message d'erreur d'un montant trop bas indique le minimum : à décider s'il faut interdire d'enchérir avant les 48 h.
