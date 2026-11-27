<?php

namespace App\Http\Backoffice\Premium\Member;

use App\_Shared\ViewModels\ViewModel;
use App\Domain\User\_UserAuth\Models\UserAuth;

/**
 * Membre vu par un membre premium : identifiant, grade, parrain, lien avec lui (filleul, demandeur) ;
 * coordonnées (nom, e-mail, téléphone, adresse, pays, nationalité) seulement pour ses filleuls et demandeurs.
 *
 * @mixin \App\Domain\User\_UserAuth\Models\UserAuth (profile.parrain chargé)
 */
class PremiumMemberViewModel extends ViewModel
{
    public function __construct(UserAuth $resource, private readonly PremiumRelations $relations)
    {
        parent::__construct($resource);
    }

    protected function present(): array
    {
        $profile = $this->profile;
        $contact = $this->relations->seesContact($this->id);
        $grade = $this->gradeCode()->value;
        $change = $this->relations->gradeChangeFor($this->resource);

        return [
            'id' => $this->id,
            'identifiant' => $this->identifiant,
            'grade_code' => $grade,
            'grade_texte' => __('member.grades.'.$grade, [], 'fr'),
            'parrain_id' => $profile?->parrain_id,
            'parrain' => $profile?->parrain?->identifiant,
            'created_at' => $this->created_at,
            'est_filleul' => $this->relations->isFilleul($this->id),
            'est_demandeur' => $this->relations->isDemandeur($this->id),
            'coordonnees_visibles' => $contact,
            // Changement de grade proposé (G -> M ou M -> G), null si le premium n'y a pas droit.
            'nouveau_grade' => $change?->value,
            'nouveau_grade_texte' => $change ? __('member.grades.'.$change->value, [], 'fr') : null,
            'nom' => $this->when($contact, fn () => $profile?->nom),
            'email' => $this->when($contact, fn () => $this->email),
            'telephone' => $this->when($contact, fn () => $profile?->telephone),
            'adresse' => $this->when($contact, fn () => $profile?->adresse),
            'pays' => $this->when($contact, fn () => $profile?->pays),
            'nationalite' => $this->when($contact, fn () => $profile?->nationalite ? __('profile.nationalities.'.$profile->nationalite->value, [], 'fr') : null),
        ];
    }
}
