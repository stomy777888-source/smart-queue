<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Ticket;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TakeNumberTest extends TestCase
{
    use RefreshDatabase;

    public function test_numbers_follow_each_other(): void
    {
        $clinic = Clinic::factory()->create(['letter' => 'A']);

        $this->assertSame('A001', $clinic->issueTicket()->label);
        $this->assertSame('A002', $clinic->issueTicket()->label);
    }

    public function test_each_clinic_counts_on_its_own(): void
    {
        $eyes = Clinic::factory()->create(['letter' => 'A']);
        $dental = Clinic::factory()->create(['letter' => 'B']);

        $eyes->issueTicket();
        $eyes->issueTicket();

        $this->assertSame('B001', $dental->issueTicket()->label);
    }

    public function test_numbers_start_again_every_day(): void
    {
        $clinic = Clinic::factory()->create();
        $clinic->issueTicket();
        $clinic->issueTicket();

        $this->travelTo(now()->addDay());

        $this->assertSame(1, $clinic->issueTicket()->number);
    }

    public function test_pressing_the_button_opens_the_new_ticket(): void
    {
        $clinic = Clinic::factory()->create();

        $response = $this->post(route('tickets.store', $clinic));

        $response->assertRedirect(route('tickets.show', Ticket::sole()));
    }

    public function test_one_phone_gets_one_number_in_a_clinic(): void
    {
        $clinic = Clinic::factory()->create();

        $this->post(route('tickets.store', $clinic));
        $this->post(route('tickets.store', $clinic));

        $this->assertDatabaseCount('tickets', 1);
    }

    public function test_one_phone_can_wait_in_two_clinics(): void
    {
        [$eyes, $dental] = Clinic::factory(2)->create();

        $this->post(route('tickets.store', $eyes));
        $this->post(route('tickets.store', $dental));

        $this->assertDatabaseCount('tickets', 2);
    }

    public function test_another_phone_gets_the_next_number(): void
    {
        $clinic = Clinic::factory()->create();

        $this->post(route('tickets.store', $clinic));
        $this->flushSession(); // a new phone
        $this->post(route('tickets.store', $clinic));

        $this->assertSame([1, 2], Ticket::orderBy('id')->pluck('number')->all());
    }

    public function test_a_closed_clinic_gives_no_numbers(): void
    {
        $clinic = Clinic::factory()->closed()->create();

        $this->post(route('tickets.store', $clinic))
            ->assertRedirect(route('home'))
            ->assertSessionHas('notice', "عيادة {$clinic->name} مغلقة الآن.");

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_the_database_refuses_the_same_number_twice(): void
    {
        $ticket = Ticket::factory()->create(['number' => 7]);

        $this->expectException(UniqueConstraintViolationException::class);

        Ticket::factory()->create(['number' => 7, 'clinic_id' => $ticket->clinic_id]);
    }
}
