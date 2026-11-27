# User stories — Membre premium (P) — Site public

> **Grade P** (barème 5) : *peut attribuer le grade de membre régulier à un général*. Désigné par l'administrateur
> parmi les inscrits. Il est le **parrain** des membres qu'il fait entrer et conduit **le règlement et la livraison**
> de leurs lots adjugés. Les importateurs des différents pays deviennent membres premium.
>
> Il fait tout ce que fait le membre régulier (enchérir, Proxy bid, achat immédiat… : voir `user-stories-M.md`), **plus** ce qui suit.
> Les écrans de gestion (filleuls, demandes) pourront aussi vivre dans le back office premium :
> voir `Http/Backoffice/Premium/user-stories-P.md`.
>
> Sources : `Doc-client/document1.pdf` (Spécifications §1-3, Cahier des charges §2, §5, §6, « Ajouts »).
> Statut (vérifié dans le code au 27/11/2026) : ✅ fait · 🟡 partiel · ⬜ à faire · ❓ à décider

---

## 1. Faire entrer de nouveaux membres

### US-SITE-P-01 — Être choisi comme destinataire des demandes ✅
**En tant que** membre premium, **je veux** apparaître dans la liste « Envoyer un message » **afin que** les généraux puissent me demander le statut de membre régulier.
- La liste des premium s'affiche en pied de page de l'écran membre (sans moi-même).
- Réf. : CdC §2 · `Http/Site/_Shared/MemberShell.php`.

### US-SITE-P-02 — Changement de grade ✅ (back office premium)
- Plus d'entrée « Changement de grade » dans le menu du site : le changement G ↔ M se fait dans le back office
  premium (bouton « Back office » → Membres → fiche du membre). Voir `Http/Backoffice/Premium/user-stories-P.md`.
- Réf. : CdC §2, §6.

### US-SITE-P-03 — Consulter les demandes reçues ⬜ (site) / ✅ (API)
**En tant que** membre premium, **je veux** voir la liste des utilisateurs qui m'ont adressé une demande **afin de** les traiter.
- Réf. : CdC §6 · API `GET /api/grade-changes/candidates`.

### US-SITE-P-04 — Faire passer un général en membre régulier (G → M) ✅ (règles) / ⬜ (écran)
**En tant que** membre premium, **je veux** accepter une demande **afin de** permettre au demandeur d'enchérir.
- Membre **sans parrain** : il doit m'avoir adressé une demande ; en validant, **je deviens son parrain**.
- Membre **avec parrain** : seul **son parrain** peut changer son grade.
- Je ne peux attribuer **que G et M** ; je ne peux pas modifier mon propre grade.
- Chaque changement est historisé (qui, quand, ancien → nouveau grade).
- Réf. : CdC §6 · `Domain/User/_UserGrad/Actions/ChangeGrade` · API `POST /api/users/{id}/grade`.

### US-SITE-P-05 — Repasser un membre régulier en général (M → G) ✅ (règles) / ⬜ (écran)
- Seulement pour **mes filleuls**.
- **Impossible temporairement** s'il a une adjudication non soldée (message explicite).
- Réf. : CdC §6.

## 2. Suivre mes filleuls

### US-SITE-P-06 — Être prévenu des adjudications de mes filleuls ✅ (envoi) / ⬜ (lecture)
- Quand un filleul remporte un lot (enchère ou achat immédiat), je reçois un message système, comme lui,
  lisible dans « Messages reçus ». ✅
- Réf. : Spécifications §3 « Notification d'adjudication ».

### US-SITE-P-07 — Voir les enchères non soldées de mes filleuls ⬜ (site) / ✅ (API)
- Menu « Enchères non soldées » : **les miennes + celles de mes filleuls**, avec le montant.
- Réf. : CdC §2 · API `GET /api/products/unsettled`.

### US-SITE-P-08 — Voir le montant d'un lot SOLD de mon filleul ✅
- Sur la liste publique, un lot SOLD n'affiche que son numéro ; **le montant reste visible pour l'adjudicataire, son parrain et l'administrateur**.
- Réf. : Spécifications §3 « Affichage de l'état Sold » · `Http/_Shared/ProductVisibility.php`.

## 3. Règlement et livraison (responsabilité du premium)

### US-SITE-P-09 — Encaisser l'acompte et le solde ❓
**En tant que** membre premium, **je veux** suivre les paiements de mes filleuls adjudicataires.
- Acompte **30 %** sous **3 jours**, reversé à l'exploitant ; puis **solde** après livraison, versé au premium,
  qui reverse en déduisant sa part (30 % de l'écart prix d'adjudication − prix de vente existant).
- ❓ Aujourd'hui hors système : seul l'administrateur marque un lot « réglé » (back office). À décider si le premium
  saisit lui-même l'acompte / la livraison / le solde.
- Réf. : CdC §5 (partiellement illisible dans le scan), « Note de répartition » 30/30/40.

### US-SITE-P-10 — Gérer un refus de livraison ❓
- Documents (CITES) refusés, plante différente des photos, ou refus de l'adjudicataire : le premium **reprend la marchandise**
  et paie le propriétaire ; elle n'est pas renvoyée à Madagascar.
- Au **3ᵉ refus**, l'exploitant peut retirer le statut premium (avec l'accord du propriétaire).
- ❓ Aucun suivi des refus dans le système aujourd'hui.
- Réf. : CdC §5.

## 4. Messages

### US-SITE-P-12 — Écrire à n'importe quel membre ✅
**En tant que** membre premium, **je veux** écrire à tout membre **afin de** répondre aux demandes et suivre mes filleuls.
- Règle (décidée le 27/11/2026) : **G et M n'écrivent qu'aux membres premium ; P et A écrivent à tous les membres** (jamais à soi-même).
- Les demandes de statut reçues apparaissent dans « Messages reçus » avec leur objet ; « Répondre » toujours possible.
- Réf. : `Http/Site/Message` · `UserAuth::canMessageAnyone()`.

## 5. Documents

### US-SITE-P-11 — Consulter les documents de mes filleuls ⬜ (site) / ✅ (API)
- Document 1 : oui. Documents 2, 3, 4, 5 : **membres parrainés uniquement**.
- Réf. : « Ajouts » (autorisations par document) · API `GET /api/documents/{numero}`.
