<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosterTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_shows_a_qr_code_for_the_sites_address(): void
    {
        $this->get('https://queue.example.com/poster')
            ->assertOk()
            ->assertSee('<svg', false)
            ->assertSee('https://queue.example.com');
    }

    public function test_localhost_is_replaced_with_an_address_phones_can_open(): void
    {
        $this->get('http://localhost:8000/poster')
            ->assertOk()
            ->assertDontSee('http://localhost:8000<', false)
            ->assertSeeText(':8000');
    }
}
