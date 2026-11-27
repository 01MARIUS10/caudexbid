<?php

namespace Tests\Concerns;

use App\Domain\User\_UserAuth\Models\UserAuth;
use App\Domain\User\_UserGrad\Models\Grade;
use App\Domain\User\_UserGrad\Models\UserGrade;
use App\Domain\User\_UserProfil\Models\UserPreference;
use App\Domain\User\_UserProfil\Models\UserProfile;
use Database\Seeders\GradeSeeder;

/**
 * Création de membres pour les tests (pas de dépendance aux comptes de démonstration) :
 *   $this->member('P'), $this->member('M', parrain: $premium), $this->member('A', 'admin').
 */
trait CreatesMembers
{
    private int $memberSequence = 0;

    protected function member(string $grade, ?string $identifiant = null, ?UserAuth $parrain = null): UserAuth
    {
        // Normalement déjà inséré une fois pour toutes (Tests\TestCase::$seeder).
        if (! Grade::query()->exists()) {
            $this->seed(GradeSeeder::class);
        }

        $identifiant ??= strtolower($grade).'_'.(++$this->memberSequence);

        $user = UserAuth::create([
            'identifiant' => $identifiant,
            'email' => $identifiant.'@caudexbid.test',
            'password' => 'password',
        ]);
        UserProfile::create([
            'membre_id' => $user->id,
            'nom' => ucfirst($identifiant),
            'nationalite' => 'korea',
            'parrain_id' => $parrain?->id,
        ]);
        UserPreference::create(['membre_id' => $user->id]);
        UserGrade::create(['user_id' => $user->id, 'grade_id' => Grade::where('code', $grade)->value('id')]);

        return $user->fresh(['currentUserGrade.grade', 'profile']);
    }
}
