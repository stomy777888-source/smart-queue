<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScreenTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_invites_people_to_take_a_number_when_nobody_is_called(): void
    {
        Clinic::factory()->create()->issueTicket();

        $this->get(route('screen'))->assertSee('خذ رقمك من جوالك')->assertSee('Take your number on your phone')->assertViewHas('calls', fn ($calls) => $calls->isEmpty());
    }

    public function test_the_newest_call_is_the_large_one(): void
    {
        $eyes = Clinic::factory()->create(['letter' => 'A']);
        $dental = Clinic::factory()->create(['letter' => 'B', 'name' => ['ar' => 'الأسنان', 'en' => 'Dental']]);
        $eyes->issueTicket();
        $dental->issueTicket();
        [$sara, $noura] = [User::factory()->for($eyes)->create(), User::factory()->for($dental)->create(['room' => 4])];

        $eyes->callNext($sara, null);
        $this->travel(1)->minutes();
        $dental->callNext($noura, null);

        $this->get(route('screen'))->assertViewHas('calls', fn ($calls) => $calls->first()->label === 'B001' && $calls->first()->room === 4)->assertSee('Dental');

        // Calling again brings the first patient back to the large place
        $this->travel(1)->minutes();
        $sara->currentTicket->callAgain();

        $this->get(route('screen'))->assertViewHas('calls', fn ($calls) => $calls->first()->label === 'A001');
    }

    public function test_finished_patients_leave_the_screen(): void
    {
        $clinic = Clinic::factory()->create(['letter' => 'A']);
        $employee = User::factory()->for($clinic)->create();
        $patient = $clinic->issueTicket();

        $clinic->callNext($employee, null);
        $this->get(route('screen'))->assertSee('A001');

        $clinic->callNext($employee, $patient->code);
        $this->get(route('screen'))->assertDontSee('A001');
    }
}
