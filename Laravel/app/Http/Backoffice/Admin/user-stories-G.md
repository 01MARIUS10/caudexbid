# User stories — Membre général (G) — Back office administrateur

> Le back office administrateur (`/backoffice`) est **réservé au grade A**. Un membre général (grade G, barème 0)
> n'y a **aucun accès** : ses usages sont sur le site public (`Http/Site/user-stories-G.md`).
>
> Statut (vérifié dans le code au 27/11/2026) : ✅ fait · 🟡 partiel · ⬜ à faire · ❓ à décider

---

### US-BOA-G-01 — Ne pas voir l'accès au back office ✅
**En tant que** membre général, **je ne vois pas** le bouton « Back office » sur le site.
- Le bouton n'est affiché que pour l'administrateur.
- Réf. : `resources/views/components/site/member-layout.blade.php`.

### US-BOA-G-02 — Être refusé si j'ouvre une adresse du back office ✅ / 🟡
**En tant que** membre général connecté, **si j'ouvre** `/backoffice/...` directement, **l'accès est refusé**.
- Toutes les routes du back office administrateur exigent le grade A (middleware `grade:A`) : réponse **403**. ✅
- Non connecté : redirection vers la page de connexion. ✅
- 🟡 La page 403 est la page standard de Laravel (pas aux couleurs du site, pas de lien de retour).
- Réf. : `Http/Middleware/EnsureGrade.php`, `routes.php` de chaque écran du back office.

### US-BOA-G-03 — Aucune action d'administration possible ✅
- Création de lots, sessions, membres, changement de grade par le back office, règlement, rapports complets :
  tout est refusé côté serveur, même par un formulaire envoyé à la main (403).

