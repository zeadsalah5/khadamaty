<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** كل فورم له عدّاد محاولات لوحده: ضغطات الاتصال أو السلة ماتقفلش فورم الحجز. */
class ThrottlePerRouteTest extends TestCase
{
    use RefreshDatabase;

    public function test_clicks_and_cart_do_not_block_the_forms(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->post('/t/click', ['type' => 'call']);
            $this->post('/cart/add', []);
        }

        foreach (['/booking', '/corporate-ac-contracts/quote', '/reviews', '/login', '/register'] as $url) {
            $this->assertNotSame(429, $this->post($url, [])->getStatusCode(), $url);
        }
    }

    public function test_each_form_still_has_its_own_limit(): void
    {
        foreach (['/booking' => 6, '/corporate-ac-contracts/quote' => 6, '/reviews' => 5, '/t/click' => 60] as $url => $max) {
            for ($i = 0; $i < $max; $i++) {
                $this->assertNotSame(429, $this->post($url, [])->getStatusCode(), "$url #$i");
            }
            $this->post($url, [])->assertStatus(429);
        }
    }

    public function test_every_throttled_route_has_a_separate_counter(): void
    {
        $seen = [];
        foreach (Route::getRoutes() as $route) {
            if (str_starts_with($route->uri(), 'livewire/')) {
                continue; // راوت المكتبة نفسها (رفع صور الداشبورد)
            }
            foreach ($route->gatherMiddleware() as $m) {
                if (is_string($m) && preg_match('/^throttle:\d+,/', $m)) {
                    $prefix = explode(',', $m)[2] ?? '';
                    $this->assertNotSame('', $prefix, $route->uri() . ' من غير عدّاد مستقل');
                    $this->assertArrayNotHasKey($prefix, $seen, $route->uri());
                    $seen[$prefix] = true;
                }
            }
        }
        $this->assertGreaterThan(10, count($seen));
    }
}
