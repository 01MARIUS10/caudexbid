# User stories — Membre régulier (M) — Back office premium

> Le back office premium (`Http/Backoffice/Premium`, **pas encore créé**) est **réservé au grade P**
> (❓ et à l'administrateur, voir `user-stories-A.md`). Un membre régulier (grade M, barème 3) n'y a **aucun accès** :
> ses usages sont sur le site public (`Http/Site/user-stories-M.md`).
>
> Statut : ✅ fait · 🟡 partiel · ⬜ à faire · ❓ à décider

---

### US-BOP-M-01 — Ne pas voir l'accès au back office premium ⬜
**En tant que** membre régulier, **je ne vois pas** de lien vers le back office premium sur le site.

### US-BOP-M-02 — Être refusé si j'ouvre une adresse du back office premium ⬜
- Toutes les routes du back office premium exigent le grade P (`EnsureGrade::for(GradeCode::Premium)`) :
  réponse **403** pour un M connecté, redirection vers la connexion sinon.
- À vérifier comme pour le back office administrateur (test : chaque route appelée par un M → 403).

### US-BOP-M-03 — Voir mon parrain ❓
- Le membre régulier a un parrain premium : à décider s'il voit son nom (sur le site, dans « Modification des informations personnelles »).
- Information affichée **sur le site**, pas dans ce back office.
