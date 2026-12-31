<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReclassifyMisattributedReferersTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_fixes_lookalike_social_visits_only(): void
    {
        $row = fn ($host, $type, $name) => ['ip' => '1.1.1.1', 'path' => '/', 'referer_host' => $host,
            'source_type' => $type, 'source_name' => $name, 'created_at' => now()];

        DB::table('visits')->insert([
            $row('cool-fix.com', 'social', 'Twitter / X'),
            $row('x.com', 'social', 'Twitter / X'),
            $row('google.com.eg', 'search', 'Google'),
            $row(null, 'ads', 'Google Ads'),
        ]);

        $migration = require database_path('migrations/2026_12_31_000100_reclassify_misattributed_referers.php');
        $migration->up();

        $this->assertDatabaseHas('visits', ['referer_host' => 'cool-fix.com', 'source_type' => 'referral', 'source_name' => 'cool-fix.com']);
        $this->assertDatabaseHas('visits', ['referer_host' => 'x.com', 'source_type' => 'social', 'source_name' => 'Twitter / X']);
        $this->assertDatabaseHas('visits', ['referer_host' => 'google.com.eg', 'source_type' => 'search', 'source_name' => 'Google']);
        $this->assertDatabaseHas('visits', ['source_type' => 'ads', 'source_name' => 'Google Ads']);
    }
}
