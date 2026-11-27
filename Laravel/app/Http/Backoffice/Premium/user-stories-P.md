# User stories — Membre premium (P) — Back office premium

> **Grade P** (barème 5). Back office premium : `Http/Backoffice/Premium`, URL `/backoffice/premium`, réservé au
> grade P (l'administrateur garde son propre back office). Tests : `tests/Feature/Backoffice/PremiumBackofficeTest.php`.
>
> Idée : réunir ici les tâches de **gestion** du premium (enchères, membres, demandeurs, filleuls), et laisser sur le
> site les usages de **membre** (enchérir, acheter, messagerie : `Http/Site/user-stories-P.md`).
>
> Sources : `Doc-client/document1.pdf` (Spécifications §1, §3, Cahier des charges §2, §5, §6, « Ajouts »).
> Statut : ✅ fait · 🟡 partiel · ⬜ à faire · ❓ à décider

---

## Accès

### US-BOP-P-01 — Entrer dans mon back office ✅
**En tant que** membre premium, **je veux** un espace de gestion **afin de** suivre les enchères et les membres.
- Bouton « Back office » sur le site (colonne de gauche) : back office premium pour P, back office administrateur pour A.
- Routes `bo.premium.*` protégées par `grade:P` ; G, M et A reçoivent 403. Le premium n'a pas accès au back office admin.
- Même gabarit que le back office administrateur (« Back office premium », « Revenir sur le site », langue en bas),
  sans « Lancer la clôture des enchères ». Écrans en français, comme le back office administrateur.

## Enchères (lecture seule)

### US-BOP-P-13 — Consulter les sessions, les lots et l'historique des enchères ✅
**En tant que** membre premium, **je veux** voir toutes les données des enchères **afin de** suivre les ventes.
- **Sessions des enchères** : titre, début, clôture, statut, nombre de lots (lien vers les lots de la session).
- **Lots** : tous sauf les brouillons ; filtres session, statut, recherche ; fiche avec prix, achat immédiat,
  adjudication et répartition, descriptions, photos et vidéo, enchères placées.
- **Historique des enchères** : toutes les enchères (manuelles et automatiques), filtres session et membre.
- **Jamais les plafonds** des enchères automatiques (le premium enchérit lui-même).
- **Prix actuel, auteur, nombre d'enchérisseurs et enchères d'un lot : publiés 48 h avant sa clôture**, comme sur le
  site (❓ à confirmer avec le client : le premium doit-il les voir plus tôt ?).
- Aucune modification possible (création de session, lots, clôture, règlement : back office administrateur).

## Membres

### US-BOP-P-14 — Consulter tous les membres ✅
- Liste de tous les membres (A, P, M, G) : grade, identifiant, parrain, lien avec moi (« Filleul », « Demande reçue »),
  date d'inscription. Recherche **sur l'identifiant seulement** ; filtres grade et « Mes filleuls / Demandes reçues ».
- **Coordonnées** (nom, e-mail, téléphone, adresse, pays, nationalité) : **mes filleuls et mes demandeurs seulement**.
- Fiche : bouton « Écrire un message » (messagerie du site).

### US-BOP-P-15 — Créer un membre ✅
- Grade **G ou M** seulement ; **je deviens son parrain** (le parrain envoyé par le formulaire est ignoré).
- Règle : `Domain/User/_UserAuth/Actions/CreateMember/CreateMemberValidation`.

## Changement de grade

### US-BOP-P-02 — Voir les demandes de statut reçues ✅
**En tant que** membre premium, **je veux** la liste des utilisateurs qui m'ont adressé une demande **afin de** les traiter.
- Liste des membres, filtre « Demandes de statut reçues » ; la fiche du demandeur affiche ses demandes (date, message).
- API : `GET /api/grade-changes/candidates`.

### US-BOP-P-03 — Accepter une demande (G → M) ✅
- Bouton « Passer en membre régulier (M) » sur la fiche d'un demandeur sans parrain ou d'un filleul G.
- En validant, je **deviens le parrain** du membre s'il n'en a pas.
- S'il a déjà un parrain, seul ce parrain peut changer son grade.
- Je n'attribue **que G ou M** ; jamais mon propre grade.
- API : `POST /api/users/{id}/grade` · règles : `Domain/User/_UserGrad/Actions/ChangeGrade`.

### US-BOP-P-04 — Repasser un filleul en général (M → G) ✅
- Bouton « Passer en membre général (G) » sur la fiche d'un filleul M.
- **Refusé tant qu'il a une adjudication non soldée** (message explicite).

### US-BOP-P-05 — Voir l'historique des changements de grade de mes filleuls ✅
- Sur la fiche de mes filleuls et demandeurs. API : `GET /api/users/{id}/grades`.

## Mes filleuls

### US-BOP-P-06 — Lister mes filleuls ✅
**En tant que** parrain, **je veux** la liste des membres dont je suis le parrain, avec leur grade et leurs coordonnées.
- Liste des membres, filtre « Mes filleuls » ; coordonnées sur leur fiche.

### US-BOP-P-07 — Suivre les adjudications non soldées de mes filleuls ⬜ (écran) · ✅ (API)
- Lots adjugés ou achetés **par mes filleuls** (et par moi), pas encore réglés, **avec le montant**.
- API : `GET /api/products/unsettled`.

### US-BOP-P-08 — Recevoir les notifications d'adjudication ✅ (site)
- À chaque adjudication d'un filleul, un message système m'est envoyé ; je le lis dans « Messages reçus » du site.

## Règlement et livraison

### US-BOP-P-09 — Suivre l'acompte, la livraison et le solde ❓
**En tant que** responsable du règlement et de la livraison, **je veux** noter, pour chaque lot de mes filleuls :
acompte reçu (**30 %** sous **3 jours**, reversé à l'exploitant), expédition / livraison, solde reçu.
- ❓ Rien n'existe dans le système ; à décider avec l'exploitant (qui saisit quoi, et ce que voit l'administrateur).
- Réf. : CdC §5 (partiellement illisible dans le scan).

### US-BOP-P-10 — Déclarer un refus de livraison ❓
- Documents CITES refusés, plante différente des photos, refus de l'adjudicataire : je reprends la marchandise et
  paie le propriétaire ; au **3ᵉ refus**, l'exploitant peut me retirer le statut premium.
- ❓ À décider : un compteur de refus visible par l'administrateur.

## Documents

### US-BOP-P-11 — Consulter les documents de mes filleuls ⬜ (écran) · ✅ (API)
- Document 1 (liste des lots) : tout. Documents **2, 3, 4, 5** : **membres parrainés uniquement**.
- Affichage écran + impression A4 paysage (comme « Rapports par session » de l'administrateur).
- API : `GET /api/documents/{numero}`.

## Messages

### US-BOP-P-12 — Échanger avec mes demandeurs et filleuls ✅ (site)
- Fait sur le site : messages reçus / envoyés, réponse à une demande de statut ; le premium écrit à tous les membres.
- ❓ À décider : faut-il aussi une messagerie dans le back office premium, ou le lien vers celle du site suffit-il ?
