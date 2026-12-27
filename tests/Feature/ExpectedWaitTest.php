<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Models\Clinic;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpectedWaitTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinic;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clinic = Clinic::factory()->create();
    }

    /**
     * Visits that finished yesterday, one for each length in minutes.
     */
    private function visitsOf(float ...$minutes): void
    {
        foreach ($minutes as $length) {
            Ticket::factory()->for($this->clinic)->create([
                'day' => today()->subDay(),
                'status' => TicketStatus::Done,
                'called_at' => now()->subDay(),
                'finished_at' => now()->subDay()->addSeconds((int) ($length * 60)),
            ]);
        }
    }

    /**
     * An employee whose room has a patient in it now.
     */
    private function busyRoom(int $room): void
    {
        $employee = User::factory()->for($this->clinic)->create(['room' => $room]);
        Ticket::factory()->for($this->clinic)->create()->call($employee);
    }

    public function test_it_says_nothing_before_it_has_seen_enough_visits(): void
    {
        $this->visitsOf(10, 10, 10, 10);

        $this->assertNull($this->clinic->expectedWait(3));
    }

    public function test_every_person_ahead_adds_one_visit(): void
    {
        $this->visitsOf(10, 10, 10, 10, 10);
        $this->busyRoom(1);

        $this->assertSame(10, $this->clinic->expectedWait(0)); // the patient inside must finish first
        $this->assertSame(40, $this->clinic->expectedWait(3));
    }

    public function test_two_rooms_halve_the_wait(): void
    {
        $this->visitsOf(10, 10, 10, 10, 10);
        $this->busyRoom(1);
        $this->busyRoom(2);

        $this->assertSame(20, $this->clinic->expectedWait(3));
    }

    public function test_an_empty_room_means_almost_no_wait(): void
    {
        $this->visitsOf(10, 10, 10, 10, 10);
        User::factory()->for($this->clinic)->create();

        $this->assertSame(0, $this->clinic->expectedWait(0));
    }

    public function test_one_forgotten_visit_does_not_spoil_the_estimate(): void
    {
        $this->visitsOf(10, 10, 10, 10, 300);
        $this->busyRoom(1);

        $this->assertSame(10, $this->clinic->expectedWait(0));
    }

    public function test_visits_under_a_minute_are_not_counted(): void
    {
        $this->visitsOf(10, 10, 10, 10, 10, .2, .2, .2, .2, .2, .2, .2, .2);
        $this->busyRoom(1);

        $this->assertSame(10, $this->clinic->expectedWait(0));
    }

    public function test_the_patient_sees_it_before_and_after_taking_a_number(): void
    {
        $this->visitsOf(12, 12, 12, 12, 12);
        $this->busyRoom(1);
        $this->clinic->issueTicket();
        $ticket = $this->clinic->issueTicket();

        $this->get(route('tickets.show', $ticket))->assertSee('الانتظار المتوقع: حوالي 25 دقيقة'); // 24 minutes, rounded up
        $this->get(route('home'))->assertSee('حوالي 40 دقيقة');
    }
}
