<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_employee_signs_in_and_out(): void
    {
        $employee = User::factory()->create();

        $this->post(route('login'), ['email' => $employee->email, 'password' => 'password'])->assertRedirect(route('desk'));
        $this->assertAuthenticatedAs($employee);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_a_wrong_password_is_refused(): void
    {
        $employee = User::factory()->create();

        $this->post(route('login'), ['email' => $employee->email, 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => 'البريد أو كلمة المرور غير صحيحة.']);
        $this->assertGuest();
    }

    public function test_the_message_does_not_say_which_emails_exist(): void
    {
        $this->post(route('login'), ['email' => 'nobody@hospital.test', 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => 'البريد أو كلمة المرور غير صحيحة.']);
    }

    public function test_guessing_a_password_is_stopped_after_five_tries(): void
    {
        $employee = User::factory()->create();

        foreach (range(1, 5) as $try) {
            $this->post(route('login'), ['email' => $employee->email, 'password' => 'wrong'])->assertRedirect();
        }

        $this->post(route('login'), ['email' => $employee->email, 'password' => 'password'])->assertTooManyRequests();
        $this->assertGuest();

        // A colleague on the same network can still sign in
        $colleague = User::factory()->create();
        $this->post(route('login'), ['email' => $colleague->email, 'password' => 'password'])->assertRedirect(route('desk'));
    }

    public function test_the_desk_is_for_employees_only(): void
    {
        $this->get(route('desk'))->assertRedirect(route('login'));

        foreach (['desk.next', 'desk.again', 'desk.no-show', 'desk.toggle'] as $action) {
            $this->post(route($action))->assertRedirect(route('login'));
        }
    }

    public function test_one_click_accounts_appear_on_a_local_computer_only(): void
    {
        $employee = User::factory()->create();

        $this->get(route('login'))->assertDontSee($employee->email);

        $this->app['env'] = 'local';
        $this->get(route('login'))->assertSee($employee->email);
    }
}
