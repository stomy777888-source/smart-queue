<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Events\ClinicChanged;
use App\Models\Clinic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class LiveUpdatesTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinic;

    private User $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clinic = Clinic::factory()->create(['letter' => 'A']);
        $this->employee = User::factory()->for($this->clinic)->create();
    }

    public function test_every_change_tells_the_open_pages(): void
    {
        Event::fake([ClinicChanged::class]);

        $this->post(route('tickets.store', $this->clinic));
        Event::assertDispatchedTimes(ClinicChanged::class, 1); // a new number

        $first = $this->clinic->tickets()->first();
        $this->delete(route('tickets.destroy', $first));
        Event::assertDispatchedTimes(ClinicChanged::class, 2); // a cancelled number

        $this->post(route('tickets.store', $this->clinic));
        Event::assertDispatchedTimes(ClinicChanged::class, 3); // another number

        $this->actingAs($this->employee)->post(route('desk.next'));
        Event::assertDispatchedTimes(ClinicChanged::class, 4); // a call

        $patient = ['current' => $this->employee->currentTicket()->first()->code];
        $this->post(route('desk.again'), $patient);
        Event::assertDispatchedTimes(ClinicChanged::class, 5); // the same number called again

        $this->post(route('desk.no-show'), $patient);
        Event::assertDispatchedTimes(ClinicChanged::class, 6); // a patient who did not come

        $this->post(route('desk.toggle'), ['open' => 0]);
        Event::assertDispatchedTimes(ClinicChanged::class, 7); // a closed clinic
    }

    public function test_next_sends_one_message_even_when_it_changes_two_patients(): void
    {
        [$first] = [$this->clinic->issueTicket(), $this->clinic->issueTicket()];
        $this->actingAs($this->employee)->post(route('desk.next'));

        Event::fake([ClinicChanged::class]);
        $this->post(route('desk.next'), ['current' => $first->code]);

        Event::assertDispatchedTimes(ClinicChanged::class, 1);
    }

    public function test_the_message_says_which_clinic_and_nothing_about_patients(): void
    {
        $message = new ClinicChanged($this->clinic->id);

        $this->assertSame(['clinic' => $this->clinic->id], get_object_vars($message));
        $this->assertSame('clinics', $message->broadcastOn()->name);
        $this->assertSame('changed', $message->broadcastAs());
    }

    public function test_calling_patients_goes_on_when_the_live_server_is_down(): void
    {
        config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.options.port' => 1]); // nothing listens there
        Log::shouldReceive('error')->once();
        $ticket = $this->clinic->issueTicket();

        $this->actingAs($this->employee)->post(route('desk.next'))->assertRedirect(route('desk'));

        $this->assertSame(TicketStatus::Called, $ticket->fresh()->status);
    }

    public function test_each_page_follows_the_right_clinics(): void
    {
        $ticket = $this->clinic->issueTicket();
        $only = "data-clinics=\"{$this->clinic->id}\"";

        $this->get(route('home'))->assertSee('data-clinics="all"', false);
        $this->get(route('screen'))->assertSee('data-clinics="all"', false);
        $this->get(route('tickets.show', $ticket))->assertSee($only, false);
        $this->actingAs($this->employee)->get(route('desk'))->assertSee($only, false);
        $this->get(route('poster'))->assertDontSee('data-clinics', false); // paper does not change
    }
}
