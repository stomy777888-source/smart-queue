<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Models\Clinic;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeskTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinic;

    private User $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clinic = Clinic::factory()->create(['letter' => 'A']);
        $this->employee = User::factory()->for($this->clinic)->create(['room' => 2]);
        $this->actingAs($this->employee);
    }

    /**
     * Press "next" on a page that shows this patient.
     */
    private function pressNext(?Ticket $onPage = null): void
    {
        $this->post(route('desk.next'), ['current' => $onPage?->code])->assertRedirect(route('desk'));
    }

    public function test_next_calls_the_first_patient_to_the_employees_room(): void
    {
        $first = $this->clinic->issueTicket();
        $this->clinic->issueTicket();

        $this->pressNext();

        $first->refresh();
        $this->assertSame(TicketStatus::Called, $first->status);
        $this->assertSame(2, $first->room);
        $this->assertTrue($first->called_at->isToday());
        $this->get(route('desk'))->assertSeeInOrder(['عندك الآن', 'A001', 'التالي', 'A002']);
    }

    public function test_next_finishes_the_patient_before(): void
    {
        [$first, $second] = [$this->clinic->issueTicket(), $this->clinic->issueTicket()];

        $this->pressNext();
        $this->pressNext($first);

        $this->assertSame(TicketStatus::Done, $first->fresh()->status);
        $this->assertNotNull($first->fresh()->finished_at);
        $this->assertSame(TicketStatus::Called, $second->fresh()->status);
    }

    public function test_the_last_patient_is_finished_when_nobody_is_waiting(): void
    {
        $only = $this->clinic->issueTicket();

        $this->pressNext();
        $this->get(route('desk'))->assertSee('إنهاء');
        $this->pressNext($only);

        $this->assertSame(TicketStatus::Done, $only->fresh()->status);
        $this->get(route('desk'))->assertSee('لا يوجد مراجع عندك')->assertSee('لا أحد ينتظر');
    }

    public function test_a_double_click_does_not_skip_a_patient(): void
    {
        [$first, $second, $third] = [$this->clinic->issueTicket(), $this->clinic->issueTicket(), $this->clinic->issueTicket()];

        $this->pressNext();
        $this->pressNext($first);
        $this->pressNext($first); // the second click still sends the first number

        $this->assertSame(TicketStatus::Called, $second->fresh()->status);
        $this->assertSame(TicketStatus::Waiting, $third->fresh()->status);
    }

    public function test_two_rooms_call_different_patients(): void
    {
        [$first, $second] = [$this->clinic->issueTicket(), $this->clinic->issueTicket()];
        $colleague = User::factory()->for($this->clinic)->create(['room' => 3]);

        $this->pressNext();
        $this->actingAs($colleague);
        $this->pressNext();

        $this->assertSame(2, $first->fresh()->room);
        $this->assertSame(3, $second->fresh()->room);
    }

    public function test_cancelled_numbers_are_skipped(): void
    {
        $this->clinic->issueTicket()->cancel();
        $second = $this->clinic->issueTicket();

        $this->pressNext();

        $this->assertSame(TicketStatus::Called, $second->fresh()->status);
    }

    public function test_a_patient_who_did_not_come_is_not_counted_as_finished(): void
    {
        $patient = $this->clinic->issueTicket();
        $this->pressNext();

        $this->post(route('desk.no-show'), ['current' => $patient->code]);

        $this->assertSame(TicketStatus::NoShow, $patient->fresh()->status);
        $this->assertNull($this->employee->currentTicket()->first());
    }

    public function test_an_old_tab_does_not_touch_the_next_patient(): void
    {
        [$first, $second] = [$this->clinic->issueTicket(), $this->clinic->issueTicket()];
        $this->pressNext();
        $this->pressNext($first);

        $this->post(route('desk.no-show'), ['current' => $first->code]); // the old tab still shows the first patient

        $this->assertSame(TicketStatus::Called, $second->fresh()->status);
    }

    public function test_an_employee_works_in_their_own_clinic_only(): void
    {
        $other = Clinic::factory()->create(['letter' => 'B'])->issueTicket();

        $this->pressNext();

        $this->assertSame(TicketStatus::Waiting, $other->fresh()->status);
        $this->get(route('desk'))->assertDontSee('B001');
    }

    public function test_the_employee_can_stop_and_start_new_numbers(): void
    {
        $this->post(route('desk.toggle'), ['open' => 0]);
        $this->post(route('tickets.store', $this->clinic));
        $this->assertDatabaseCount('tickets', 0);

        $this->post(route('desk.toggle'), ['open' => 1]);
        $this->post(route('tickets.store', $this->clinic));
        $this->assertDatabaseCount('tickets', 1);
    }
}
