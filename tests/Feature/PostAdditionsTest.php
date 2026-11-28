<?php

namespace Tests\Feature;

use App\Console\Commands\ApplyPostAdditions;
use Tests\TestCase;

class PostAdditionsTest extends TestCase
{
    public function test_inserts_before_booking_section(): void
    {
        $out = ApplyPostAdditions::insert("## a\nx\n\n## احجز صيانة\ny", "## جديد\nz");
        $this->assertLessThan(strpos($out, '## احجز'), strpos($out, '## جديد'));
    }

    public function test_additions_file_is_valid(): void
    {
        $data = require database_path('seeders/data/post_additions.php');
        $this->assertNotEmpty($data);
        foreach ($data as $md) {
            $this->assertStringNotContainsString('TODO', $md);
            $this->assertMatchesRegularExpression('/^##\s/mu', $md);
        }
    }
}
