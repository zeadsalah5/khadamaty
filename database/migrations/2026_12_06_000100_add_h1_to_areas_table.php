<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('areas', 'h1')) {
            Schema::table('areas', function (Blueprint $table) {
                $table->string('h1')->nullable()->after('name_ar');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('areas', 'h1')) {
            Schema::table('areas', fn (Blueprint $table) => $table->dropColumn('h1'));
        }
    }
};
