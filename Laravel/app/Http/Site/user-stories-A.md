# User stories — Administrateur (A) — Site public

> **Grade A** (barème 8) : *administrateur du système* (l'exploitant). Il gère tout depuis le back office
> (voir `Http/Backoffice/Admin/user-stories-A.md`). Sur le site public, il voit l'écran membre comme les autres,
> avec quelques droits en plus et **sans enchérir**.
>
> Sources : `Doc-client/document1.pdf` (Spécifications §3, Cahier des charges §2, §6, « Ajouts »).
> Statut (vérifié dans le code au 27/11/2026) : ✅ fait · 🟡 partiel · ⬜ à faire · ❓ à décider

---

### US-SITE-A-01 — Voir le site comme un membre ✅
**En tant qu'**administrateur, **je veux** voir l'écran membre (lots de la session, détail, bandeau) **afin de** contrôler ce que voient les membres.
- En-tête : identifiant + `ⓐ` (administrateur).
- Réf. : CdC §2.

### US-SITE-A-02 — Aller au back office depuis le site ✅
- Bouton « Back office » dans la colonne de gauche (et en bas sur mobile), visible **uniquement** pour A.
- Réf. : `components/site/member-layout.blade.php`.

### US-SITE-A-03 — Ne pas enchérir ✅
- Seuls M et P enchérissent : pour A, le bouton « Enchérir » est inactif et le serveur refuse enchère et achat immédiat.
- Réf. : Spécifications §3 « Admissibilité », CdC §6 (barème : `peut_encherir` = non pour A).

### US-SITE-A-04 — Voir les prix avant les 48 h ✅ ❓
- Comportement actuel : l'administrateur voit prix actuel, prochaine enchère, enchérisseurs et achat immédiat **à tout moment**.
- ❓ Le cahier des charges ne le précise pas : à confirmer.
- Réf. : `Http/_Shared/ProductVisibility.php` (`canSeePrices`).

### US-SITE-A-05 — Voir le montant des lots SOLD ✅
- Le montant d'un lot SOLD reste visible pour l'administrateur (comme pour l'adjudicataire et son parrain).
- Réf. : Spécifications §3 « Affichage de l'état Sold ».

### US-SITE-A-06 — Changement de grade ✅ (back office)
- Pas d'entrée « Changement de grade » dans le menu du site : l'administrateur change tout grade depuis
  son back office (« Liste des membres » → fiche membre).
- Réf. : CdC §2, §6.

### US-SITE-A-07 — Écrire aux membres / lire mes messages ✅
- Règle (décidée le 27/11/2026) : **G et M n'écrivent qu'aux membres premium ; P et A écrivent à tous les membres** (jamais à soi-même).
- Sur le site (« Messages reçus / envoyés », « Écrire un message ») comme dans le back office (Messagerie).
- Les messages système (notifications d'adjudication) partent au nom du compte `admin` (`config/caudexbid.php`).

### US-SITE-A-08 — Consulter tous les documents ✅ (back office)
- Documents 1 à 5 : **toutes les données** (affichage + impression A4 paysage), depuis « Rapports par session ».
- Réf. : « Ajouts » (autorisations par document).
