# User stories — Administrateur (A) — Back office premium

> Le back office premium (`Http/Backoffice/Premium`) **n'existe pas encore**. L'administrateur a déjà tous les droits
> depuis le back office administrateur (`Http/Backoffice/Admin/user-stories-A.md`) : changement de tout grade,
> toutes les adjudications non soldées, tous les documents, toute la messagerie.
>
> Statut : ✅ fait · 🟡 partiel · ⬜ à faire · ❓ à décider

---

### US-BOP-A-01 — Accéder au back office premium ? ❓
- Option 1 : **réservé à P** ; l'administrateur fait tout depuis son propre back office (aucun doublon).
- Option 2 : **P et A** ; l'administrateur y voit l'espace d'un premium donné (« voir comme andy88 ») pour l'aider
  ou contrôler ses filleuls.
- À décider avant de créer les routes (`EnsureGrade::for(GradeCode::Premium)` ou `(…Premium, GradeCode::Admin)`).

### US-BOP-A-02 — Superviser les premium depuis le back office administrateur ✅ / ⬜
- ✅ Voir les membres premium, leurs filleuls (fiche membre), leurs adjudications (documents 2 à 5, toutes données).
- ⬜ Voir le suivi acompte / livraison / solde et les refus de livraison saisis par les premium
  (dépend de US-BOP-P-09 et P-10).

### US-BOP-A-03 — Désigner et retirer un membre premium ✅
- Désignation parmi les inscrits et retrait (ex. après 3 refus de livraison) : par le changement de grade du back office administrateur.
