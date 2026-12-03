<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Catalogue entries are safe anywhere. Demo accounts, rules and patients are
     * synthetic and never seeded in production.
     */
    public function run(): void
    {
        $this->call(CatalogueSeeder::class);

        if (! app()->isProduction()) {
            $this->call([
                DemoRuleSeeder::class,
                DemoAccountSeeder::class,
                DemoKnowledgeSeeder::class,
                DemoConsultationSeeder::class,
            ]);
        }
    }
}
