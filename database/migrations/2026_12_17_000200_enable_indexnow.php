<?php

use App\Support\Settings;
use Illuminate\Database\Migrations\Migration;

/**
 * IndexNow: بنولّد مفتاح (32 hex) لو مفيش، ونفعّله.
 * المفتاح مش سرّي (بيتعرض على /{key}.txt)، وبيتغيّر بس لو اتمسح.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (trim((string) Settings::get('indexnow_key')) === '') {
            Settings::set('indexnow_key', bin2hex(random_bytes(16)), 'seo');
        }

        Settings::set('indexnow_enabled', true, 'seo');
    }

    public function down(): void
    {
        Settings::set('indexnow_enabled', false, 'seo');
    }
};
