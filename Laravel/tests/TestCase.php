<?php

namespace Tests;

use Database\Seeders\GradeSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Barème des grades inséré une seule fois, à la création de la base (RefreshDatabase : migrate:fresh --seeder),
     * hors des transactions annulées après chaque test. L'insérer à chaque test ferait monter l'AUTO_INCREMENT
     * (non annulé par MySQL) jusqu'à dépasser la clé tinyint de « grades » (255).
     */
    protected string $seeder = GradeSeeder::class;

    /**
     * Garde-fou : les tests vident leur base (RefreshDatabase). On refuse de démarrer si ce n'est pas une base de test
     * (nom finissant par « _test »), par exemple si la configuration est en cache (php artisan config:cache) :
     * Laravel ignorerait alors phpunit.xml et utiliserait la base de production.
     */
    protected function setUpTraits()
    {
        $connection = config('database.default');
        $database = (string) config("database.connections.{$connection}.database");

        if (! str_ends_with($database, '_test')) {
            throw new \RuntimeException("Tests refusés : la base « {$database} » n'est pas une base de test (nom en « _test » attendu). "
                .'Si la configuration est en cache : php artisan config:clear.');
        }

        return parent::setUpTraits();
    }
}
