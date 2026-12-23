<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Smoke test: every page renders for every role using the demo seed data.
 */
class PageRenderingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_guest_pages_render_and_protected_pages_redirect(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Sign in');
        $this->get(route('register'))->assertOk();
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get('/')->assertRedirect('/dashboard');
    }

    public function test_every_page_renders_for_each_role(): void
    {
        $emails = ['admin@company.test', 'it.head@company.test', 'it.exec1@company.test', 'employee@company.test'];

        foreach ($emails as $email) {
            $user = User::where('email', $email)->sole();
            $this->actingAs($user);

            $this->get(route('dashboard'))->assertOk();
            $this->get(route('tickets.create'))->assertOk();
            $this->get(route('notifications.index'))->assertOk();
            $this->get(route('profile.edit'))->assertOk();

            foreach (['mine', 'assigned', 'department', 'unassigned', 'all'] as $view) {
                $this->get(route('tickets.index', ['view' => $view, 'search' => 'a', 'status' => 'active']))->assertOk();
            }

            foreach (Ticket::visibleTo($user)->get() as $ticket) {
                $this->get(route('tickets.show', $ticket))->assertOk()->assertSee($ticket->ticket_number);
            }
        }
    }

    public function test_admin_pages_render(): void
    {
        $this->actingAs(User::where('email', 'admin@company.test')->sole());

        $this->get(route('admin.departments.index'))->assertOk();
        $this->get(route('admin.departments.create'))->assertOk();
        $this->get(route('admin.departments.edit', Department::first()))->assertOk();
        $this->get(route('admin.users.index', ['role' => 'executive']))->assertOk();
        $this->get(route('admin.users.create'))->assertOk();
        $this->get(route('admin.users.edit', User::first()))->assertOk();
    }
}
