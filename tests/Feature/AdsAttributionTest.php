<?php

namespace Tests\Feature;

use App\Models\ContactClick;
use App\Models\Visit;
use App\Support\VisitAttribution;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdsAttributionTest extends TestCase
{
    use RefreshDatabase;

    public function test_gclid_visit_is_recorded_as_ads(): void
    {
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/120.0 Safari/537.36'])
            ->get('/?gclid=abc123')->assertOk();
        $this->assertSame('ads', Visit::latest('id')->value('source_type'));
    }

    public function test_click_is_attributed_to_ads_visit_from_same_ip(): void
    {
        Visit::create(['ip' => '1.2.3.4', 'path' => '/', 'method' => 'GET', 'is_bot' => false, 'source_type' => 'ads', 'source_name' => 'Google Ads']);
        Visit::create(['ip' => '1.2.3.4', 'path' => '/services', 'method' => 'GET', 'is_bot' => false, 'source_type' => 'internal']);
        $click = ContactClick::create(['type' => 'call', 'path' => '/services', 'ip' => '1.2.3.4']);

        $this->assertSame('ads', VisitAttribution::forIp($click->ip, $click->created_at)['type']);
        $this->assertSame(1, VisitAttribution::adClicks('call', now()->subDay()));
        $this->assertSame('direct', VisitAttribution::forIp('9.9.9.9', now())['type']);
    }

    public function test_source_filter_and_admin_page(): void
    {
        Visit::create(['ip' => '1.1.1.1', 'path' => '/', 'method' => 'GET', 'is_bot' => false, 'source_type' => 'ads', 'source_name' => 'Google Ads']);
        Visit::create(['ip' => '2.2.2.2', 'path' => '/', 'method' => 'GET', 'is_bot' => false, 'source_type' => 'search', 'source_name' => 'Google']);
        ContactClick::create(['type' => 'call', 'ip' => '1.1.1.1']);
        ContactClick::create(['type' => 'call', 'ip' => '2.2.2.2']);
        ContactClick::create(['type' => 'whatsapp', 'ip' => '3.3.3.3']);

        $this->assertSame(1, VisitAttribution::scopeSource(ContactClick::query(), 'ads')->count());
        $this->assertSame(1, VisitAttribution::scopeSource(ContactClick::query(), 'search')->count());
        $this->assertSame(1, VisitAttribution::scopeSource(ContactClick::query(), 'direct')->count());

        $admin = \App\Models\User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/admin/contact-clicks')->assertOk()->assertSee('1.1.1.1');
    }
}
