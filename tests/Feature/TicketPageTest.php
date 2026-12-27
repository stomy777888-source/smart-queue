<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Models\Clinic;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TicketPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_shows_the_number_and_how_many_are_ahead(): void
    {
        $clinic = Clinic::factory()->create(['letter' => 'A', 'name' => ['ar' => 'العيون']]);
        $clinic->issueTicket();
        $clinic->issueTicket();
        $clinic->issueTicket();
        $mine = $clinic->issueTicket();

        $this->get(route('tickets.show', $mine))
            ->assertOk()
            ->assertSee('A004')
            ->assertSee('العيون')
            ->assertSee('قبلك 3 أشخاص');
    }

    public function test_the_first_patient_is_next(): void
    {
        $ticket = Clinic::factory()->create()->issueTicket();

        $this->get(route('tickets.show', $ticket))->assertSee('أنت التالي');
    }

    public function test_only_patients_who_are_really_ahead_are_counted(): void
    {
        $clinic = Clinic::factory()->create();
        Ticket::factory()->for($clinic)->create(['number' => 1, 'day' => today()->subDay()]);
        Ticket::factory()->create(['number' => 2]); // another clinic
        Ticket::factory()->for($clinic)->create(['number' => 3, 'status' => TicketStatus::Cancelled]);
        Ticket::factory()->for($clinic)->create(['number' => 4]);
        $mine = Ticket::factory()->for($clinic)->create(['number' => 5]);
        Ticket::factory()->for($clinic)->create(['number' => 6]);

        $this->assertSame(1, $mine->aheadCount());
    }

    public function test_a_ticket_cannot_be_opened_by_guessing(): void
    {
        $ticket = Clinic::factory()->create()->issueTicket();

        $this->get("/tickets/{$ticket->id}")->assertNotFound()->assertSee('الصفحة غير موجودة');
        $this->get('/tickets/'.Str::ulid())->assertNotFound();
    }

    public function test_cancelling_moves_the_others_forward(): void
    {
        $clinic = Clinic::factory()->create(['letter' => 'A']);
        $first = $clinic->issueTicket();
        $second = $clinic->issueTicket();

        $this->delete(route('tickets.destroy', $first))
            ->assertRedirect(route('home'))
            ->assertSessionHas('notice', 'أُلغي الرقم A001.');

        $this->assertSame(TicketStatus::Cancelled, $first->fresh()->status);
        $this->assertSame(0, $second->aheadCount());
        $this->get(route('tickets.show', $first))->assertSee('انتهى هذا الرقم');
    }

    public function test_a_phone_can_take_a_new_number_after_cancelling(): void
    {
        $clinic = Clinic::factory()->create();

        $this->post(route('tickets.store', $clinic));
        $this->delete(route('tickets.destroy', Ticket::sole()));
        $this->post(route('tickets.store', $clinic));

        $this->assertSame([1, 2], Ticket::orderBy('id')->pluck('number')->all());
    }

    public function test_the_page_says_where_to_go_when_the_number_is_called(): void
    {
        $clinic = Clinic::factory()->create();
        $ticket = $clinic->issueTicket();
        $clinic->callNext(User::factory()->for($clinic)->create(['room' => 5]), null);

        $this->get(route('tickets.show', $ticket))->assertSeeInOrder(['حان دورك', 'غرفة', '5']);
    }

    public function test_a_called_number_cannot_be_cancelled(): void
    {
        $clinic = Clinic::factory()->create();
        $ticket = $clinic->issueTicket();
        $clinic->callNext(User::factory()->for($clinic)->create(), null);

        $this->delete(route('tickets.destroy', $ticket))->assertRedirect(route('tickets.show', $ticket));

        $this->assertSame(TicketStatus::Called, $ticket->fresh()->status);
    }

    public function test_a_called_patient_who_scans_again_goes_back_to_the_same_number(): void
    {
        $clinic = Clinic::factory()->create();
        $this->post(route('tickets.store', $clinic));
        $clinic->callNext(User::factory()->for($clinic)->create(), null);

        $this->post(route('tickets.store', $clinic))->assertRedirect(route('tickets.show', Ticket::sole()));
        $this->get(route('home'))->assertSee(Ticket::sole()->label);
    }

    public function test_the_page_says_how_the_visit_ended(): void
    {
        $done = Ticket::factory()->create(['status' => TicketStatus::Done]);
        $noShow = Ticket::factory()->create(['status' => TicketStatus::NoShow]);

        $this->get(route('tickets.show', $done))->assertSee('انتهت زيارتك');
        $this->get(route('tickets.show', $noShow))->assertSee('نادينا رقمك ولم تحضر');
    }

    public function test_yesterdays_number_is_over(): void
    {
        $ticket = Clinic::factory()->create()->issueTicket();

        $this->travelTo(now()->addDay());

        $this->get(route('tickets.show', $ticket))->assertSee('انتهى هذا الرقم');
    }

    public function test_the_first_page_shows_clinics_waiting_counts_and_this_phones_number(): void
    {
        $eyes = Clinic::factory()->create(['letter' => 'A', 'name' => ['ar' => 'العيون']]);
        $dental = Clinic::factory()->create(['letter' => 'B', 'name' => ['ar' => 'الأسنان']]);
        Clinic::factory()->closed()->create(['letter' => 'C', 'name' => ['ar' => 'العظام']]);
        $dental->issueTicket();
        $dental->issueTicket();

        $this->post(route('tickets.store', $eyes));

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder(['العيون', 'A001', 'الأسنان', 'شخصان ينتظران', 'العظام', 'مغلقة']);
    }
}
