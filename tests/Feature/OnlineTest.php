<?php

namespace Tests\Feature;

use App\Models\Clinic;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * What changes when the site runs on the internet, behind the host's own server.
 */
class OnlineTest extends TestCase
{
    use RefreshDatabase;

    public function test_links_use_https_when_the_server_in_front_says_so(): void
    {
        config(['trustedproxy.proxies' => '*']);
        $clinic = Clinic::factory()->create();

        $this->get('http://queue.example', ['X-Forwarded-Proto' => 'https'])
            ->assertSee("https://queue.example/clinics/{$clinic->id}/tickets", false)
            ->assertDontSee('http://queue.example', false);
    }

    public function test_a_stranger_cannot_pretend_to_be_that_server(): void
    {
        $this->get('/', ['X-Forwarded-Host' => 'evil.example'])->assertOk()->assertDontSee('evil.example', false);
    }

    public function test_another_site_cannot_show_the_pages_inside_its_own(): void
    {
        $this->get('/')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }
}
