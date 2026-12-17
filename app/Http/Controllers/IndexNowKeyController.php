<?php

namespace App\Http\Controllers;

use App\Support\IndexNow;
use Illuminate\Http\Response;

/** ملف التحقق بتاع IndexNow: /{key}.txt بيرجّع المفتاح نفسه (لو هو المفتاح المتسجّل بس). */
class IndexNowKeyController extends Controller
{
    public function __invoke(string $key): Response
    {
        $current = IndexNow::key();
        abort_unless($current !== '' && hash_equals($current, $key), 404);

        return response($current, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
