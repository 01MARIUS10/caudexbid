# User stories — Membre premium (P) — Back office administrateur

> Le back office administrateur (`/backoffice`) est **réservé au grade A**. Un membre premium (grade P, barème 5)
> n'y a **aucun accès** : ses usages sont sur le site public (`Http/Site/user-stories-P.md`) et dans le back office premium (`Http/Backoffice/Premium/user-stories-P.md`).
>
> Statut (vérifié dans le code au 27/11/2026) : ✅ fait · 🟡 partiel · ⬜ à faire · ❓ à décider

---

### US-BOA-P-01 — Ne pas voir l'accès au back office ✅
**En tant que** membre premium, **je ne vois pas** le bouton « Back office » sur le site.
- Le bouton n'est affiché que pour l'administrateur.
- Réf. : `resources/views/components/site/member-layout.blade.php`.

### US-BOA-P-02 — Être refusé si j'ouvre une adresse du back office ✅ / 🟡
**En tant que** membre premium connecté, **si j'ouvre** `/backoffice/...` directement, **l'accès est refusé**.
- Toutes les routes du back office administrateur exigent le grade A (middleware `grade:A`) : réponse **403**. ✅
- Non connecté : redirection vers la page de connexion. ✅
- 🟡 La page 403 est la page standard de Laravel (pas aux couleurs du site, pas de lien de retour).
- Réf. : `Http/Middleware/EnsureGrade.php`, `routes.php` de chaque écran du back office.

### US-BOA-P-03 — Aucune action d'administration possible ✅
- Création de lots, sessions, membres, changement de grade par le back office, règlement, rapports complets :
  tout est refusé côté serveur, même par un formulaire envoyé à la main (403).
- Le changement de grade **de mes filleuls** (G ↔ M) passe par le site / le back office premium, pas par celui-ci.
