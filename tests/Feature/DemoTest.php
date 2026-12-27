<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Models\Clinic;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class DemoTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinic;

    private User $employee;

    protected function setUp(): void
    {
        parent::setUp();

        config(['hospital.demo' => true]);
        $this->clinic = Clinic::factory()->create(['letter' => 'B']);
        $this->employee = User::factory()->for($this->clinic)->create();
    }

    public function test_a_real_hospital_has_no_demo(): void
    {
        config(['hospital.demo' => false]);

        $this->get(route('demo'))->assertNotFound();
        $this->post(route('demo'))->assertNotFound();
        $this->post(route('demo.employee'), ['employee' => $this->employee->id])->assertNotFound();
        $this->assertGuest();
    }

    public function test_the_page_has_an_employee_from_each_clinic_and_the_manager(): void
    {
        User::factory()->for($this->clinic)->create(['room' => 2]);
        $manager = User::factory()->manager()->create();

        $this->get(route('demo'))
            ->assertOk()
            ->assertSee(asset('demo-card.png')) // the picture under a shared link
            ->assertViewHas('employees', fn ($employees) => $employees->pluck('id')->sort()->values()->all() === [$this->employee->id, $manager->id]);
    }

    public function test_opening_the_page_changes_nothing(): void
    {
        $this->get(route('demo')); // a search engine does this too

        $this->assertSame(0, Ticket::count());
    }

    public function test_the_visitor_gets_a_number_with_one_person_before_it(): void
    {
        $this->clinic->update(['is_open' => false]); // what an earlier visitor did

        $this->post(route('demo'))->assertRedirect(route('tickets.show', $mine = Ticket::latest('number')->first()));

        $this->assertSame(1, $mine->aheadCount());
        $this->assertTrue($this->clinic->fresh()->is_open);
        $this->get(route('home'))->assertSee($mine->label);
    }

    public function test_starting_again_gives_the_old_number_back(): void
    {
        $this->post(route('demo'));
        $old = Ticket::latest('number')->first();

        $this->post(route('demo'));

        $this->assertSame(TicketStatus::Cancelled, $old->fresh()->status);
        $this->assertSame(1, Ticket::latest('number')->first()->aheadCount());
    }

    public function test_numbers_that_earlier_visitors_left_do_not_pile_up(): void
    {
        $left = collect(range(1, 6))->map(fn () => $this->clinic->issueTicket());
        $this->travel(6)->minutes();

        $this->post(route('demo'));

        $this->assertSame(1, Ticket::latest('number')->first()->aheadCount());
        $this->assertTrue($left->last()->fresh()->isWaiting());
    }

    public function test_the_visitor_moves_between_employees_and_the_phone_keeps_its_numbers(): void
    {
        $manager = User::factory()->manager()->create();
        $this->post(route('demo'));

        $this->post(route('demo.employee'), ['employee' => $this->employee->id])->assertRedirect(route('desk'));
        $this->get(route('desk'))->assertOk();
        Auth::forgetGuards(); // a new request asks who it is again

        $this->post(route('demo.employee'), ['employee' => $manager->id])->assertRedirect(route('statistics'));
        $this->get(route('statistics'))->assertOk();

        $this->get(route('home'))->assertSee(Ticket::latest('number')->first()->label);
    }

    public function test_an_account_with_its_own_password_stays_closed(): void
    {
        $this->employee->update(['password' => 'a real password']);

        $this->post(route('demo.employee'), ['employee' => $this->employee->id])->assertForbidden();
        $this->assertGuest();
    }

    public function test_the_made_up_hospital_is_busy_at_any_hour(): void
    {
        foreach (['2026-12-27 00:05', '2026-12-31 23:50'] as $time) {
            $this->travelTo($time);
            $this->seed(DatabaseSeeder::class);

            $today = Ticket::today()->get()->countBy(fn (Ticket $ticket) => $ticket->status->value);

            $this->assertSame(6, $today['called']); // one patient in every room
            $this->assertGreaterThan(5, $today['waiting']);
            $this->assertSame(0, Ticket::where('created_at', '>', now())->orWhere('finished_at', '>', now())->count());
        }

        // The second time added only the days between the two
        $this->assertSame(1, Ticket::whereDate('day', '2026-12-28')->distinct()->count('day'));
        $this->assertSame(Ticket::count(), Ticket::distinct()->count('code'));
    }
}
