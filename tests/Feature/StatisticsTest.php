<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Models\Clinic;
use App\Models\Ticket;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatisticsTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinic;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-23 12:00'); // a Wednesday
        $this->clinic = Clinic::factory()->create(['name' => ['ar' => 'العيون']]);
        $this->actingAs(User::factory()->manager()->create());
    }

    private function visit(CarbonInterface|string $arrived, ?int $waited, TicketStatus $status = TicketStatus::Done, ?Clinic $clinic = null): void
    {
        $arrived = now()->parse($arrived);

        Ticket::factory()->for($clinic ?? $this->clinic)->create([
            'day' => $arrived->toDateString(),
            'status' => $status,
            'created_at' => $arrived,
            'called_at' => $waited === null ? null : $arrived->copy()->addMinutes($waited),
        ]);
    }

    public function test_only_a_manager_opens_the_statistics(): void
    {
        $this->get(route('statistics'))->assertOk();
        $this->get(route('desk'))->assertForbidden();

        $this->actingAs(User::factory()->for($this->clinic)->create());
        $this->get(route('statistics'))->assertForbidden()->assertSee('هذه الصفحة غير متاحة لك');

        auth()->logout();
        $this->get(route('statistics'))->assertRedirect(route('login'));
    }

    public function test_a_manager_lands_on_the_statistics_after_signing_in(): void
    {
        auth()->logout();
        $manager = User::factory()->manager()->create();

        $this->post(route('login'), ['email' => $manager->email, 'password' => 'password'])->assertRedirect(route('statistics'));
        $this->get(route('login'))->assertRedirect(route('statistics'));
    }

    public function test_the_average_wait_is_compared_with_the_period_before(): void
    {
        $this->visit('2026-12-20 09:00', 10);
        $this->visit('2026-12-21 09:00', 20);
        $this->visit('2026-12-21 10:00', null, TicketStatus::Cancelled); // was never called
        $this->visit('2026-12-14 09:00', 25);                            // the week before

        $this->get(route('statistics', ['days' => 7]))
            ->assertViewHas('wait', 15.0)
            ->assertViewHas('waitBefore', 25.0)
            ->assertSee('أقل بـ 10 دقائق من الفترة السابقة');
    }

    public function test_today_counts_only_in_its_own_period(): void
    {
        $this->visit('2026-12-22 09:00', 10);
        $this->visit('2026-12-23 09:00', 50);

        $this->get(route('statistics', ['days' => 1]))->assertViewHas('wait', 50.0);
        $this->get(route('statistics', ['days' => 7]))->assertViewHas('wait', 10.0);
    }

    public function test_busy_times_are_for_one_usual_day(): void
    {
        // Two Mondays: four patients, then two. A usual Monday has three.
        foreach (['2026-12-14', '2026-12-14', '2026-12-14', '2026-12-14', '2026-12-21', '2026-12-21'] as $day) {
            $this->visit("$day 10:15", 5);
        }

        $this->get(route('statistics'))
            ->assertViewHas('arrivals', fn ($arrivals) => $arrivals[1][10] === 3)
            ->assertSee('أزحم وقت يوم الاثنين من 10 ص إلى 11 ص، حوالي 3 مراجعين في الساعة.');
    }

    public function test_the_clinic_with_the_longest_wait_comes_first(): void
    {
        $dental = Clinic::factory()->create(['name' => ['ar' => 'الأسنان']]);
        $this->visit('2026-12-21 09:00', 5);
        $this->visit('2026-12-21 09:00', 40, clinic: $dental);

        $this->get(route('statistics'))->assertSeeInOrder(['الأسنان', '40 دقيقة', 'العيون', '5 دقائق']);
    }

    public function test_it_shows_how_the_numbers_ended(): void
    {
        $this->visit('2026-12-21 09:00', 5);
        $this->visit('2026-12-21 09:10', 5);
        $this->visit('2026-12-21 09:20', 5, TicketStatus::NoShow);
        $this->visit('2026-12-21 09:30', null, TicketStatus::Cancelled);
        $this->visit('2026-12-21 09:40', null, TicketStatus::Waiting); // left without a word

        $this->get(route('statistics'))->assertViewHas('endings', fn ($endings) => $endings->all() === ['done' => 2, 'no_show' => 1, 'cancelled' => 1]);
    }

    public function test_an_empty_period_says_so(): void
    {
        $this->get(route('statistics', ['days' => 7]))->assertOk()->assertSee('لا توجد زيارات في هذه الفترة.');
        $this->get(route('statistics', ['days' => 'x']))->assertOk()->assertViewHas('days', 30);
    }

    public function test_made_up_numbers_are_marked_in_demo_mode(): void
    {
        $this->get(route('statistics'))->assertDontSee('هذه أرقام تجريبية');

        config(['hospital.demo' => true]);
        $this->get(route('statistics'))->assertSee('هذه أرقام تجريبية');
    }
}
