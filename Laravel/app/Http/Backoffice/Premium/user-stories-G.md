# User stories — Membre général (G) — Back office premium

> Le back office premium (`Http/Backoffice/Premium`, **pas encore créé**) est **réservé au grade P**
> (❓ et à l'administrateur, voir `user-stories-A.md`). Un membre général (grade G, barème 0) n'y a **aucun accès** :
> ses usages sont sur le site public (`Http/Site/user-stories-G.md`).
>
> Statut : ✅ fait · 🟡 partiel · ⬜ à faire · ❓ à décider

---

### US-BOP-G-01 — Ne pas voir l'accès au back office premium ⬜
**En tant que** membre général, **je ne vois pas** de lien vers le back office premium sur le site.

### US-BOP-G-02 — Être refusé si j'ouvre une adresse du back office premium ⬜
- Toutes les routes du back office premium exigent le grade P (`EnsureGrade::for(GradeCode::Premium)`) :
  réponse **403** pour un G connecté, redirection vers la connexion sinon.
- À vérifier comme pour le back office administrateur (test : chaque route appelée par un G → 403).

### US-BOP-G-03 — Voir mon parrain ❓
- Un général n'a pas encore de parrain tant qu'aucun premium n'a accepté sa demande (sauf parrain donné à l'inscription).
- Information affichée **sur le site**, pas dans ce back office.
