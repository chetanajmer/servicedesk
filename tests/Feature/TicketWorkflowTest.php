<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TicketWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private Department $it;

    private User $head;

    private User $executive;

    private User $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->it = Department::factory()->create(['name' => 'IT', 'code' => 'IT']);
        $this->head = User::factory()->headOf($this->it)->create();
        $this->executive = User::factory()->executiveOf($this->it)->create();
        $this->employee = User::factory()->create();
    }

    public function test_employee_can_raise_a_ticket_and_department_head_is_notified(): void
    {
        Notification::fake();
        Storage::fake('local');

        $category = Category::factory()->for($this->it)->create();

        $response = $this->actingAs($this->employee)->post(route('tickets.store'), [
            'department_id' => $this->it->id,
            'category_id' => $category->id,
            'priority' => 'high',
            'subject' => 'Laptop not booting',
            'description' => 'Stuck on the logo screen.',
            'attachments' => [UploadedFile::fake()->image('screen.png')],
        ]);

        $ticket = Ticket::sole();

        $response->assertRedirect(route('tickets.show', $ticket));
        $this->assertSame('IT-000001', $ticket->ticket_number);
        $this->assertSame(TicketStatus::Open, $ticket->status);
        $this->assertSame($this->employee->id, $ticket->requester_id);
        $this->assertNotNull($ticket->due_at);
        $this->assertCount(1, $ticket->attachments);
        Storage::disk('local')->assertExists($ticket->attachments->first()->path);

        Notification::assertSentTo($this->head, TicketNotification::class);
        Notification::assertNotSentTo($this->executive, TicketNotification::class);
    }

    public function test_category_must_belong_to_the_selected_department(): void
    {
        $otherCategory = Category::factory()->create();

        $this->actingAs($this->employee)->post(route('tickets.store'), [
            'department_id' => $this->it->id,
            'category_id' => $otherCategory->id,
            'priority' => 'low',
            'subject' => 'Test',
            'description' => 'Test',
        ])->assertSessionHasErrors('category_id');
    }

    public function test_department_head_assigns_ticket_and_executive_and_requester_are_notified(): void
    {
        Notification::fake();
        $ticket = Ticket::factory()->for($this->it)->for($this->employee, 'requester')->create();

        $this->actingAs($this->head)
            ->post(route('tickets.assign', $ticket), ['assigned_to' => $this->executive->id])
            ->assertSessionHasNoErrors();

        $ticket->refresh();
        $this->assertSame($this->executive->id, $ticket->assigned_to);
        $this->assertSame($this->head->id, $ticket->assigned_by);
        $this->assertSame(TicketStatus::Assigned, $ticket->status);

        Notification::assertSentTo($this->executive, TicketNotification::class);
        Notification::assertSentTo($this->employee, TicketNotification::class);
    }

    public function test_tickets_cannot_be_assigned_to_someone_outside_the_department(): void
    {
        $hrExecutive = User::factory()->executiveOf(Department::factory()->create())->create();
        $ticket = Ticket::factory()->for($this->it)->create();

        $this->actingAs($this->head)
            ->post(route('tickets.assign', $ticket), ['assigned_to' => $hrExecutive->id])
            ->assertSessionHasErrors('assigned_to');

        $this->assertNull($ticket->fresh()->assigned_to);
    }

    public function test_only_the_head_of_the_tickets_department_can_assign(): void
    {
        $ticket = Ticket::factory()->for($this->it)->create();
        $otherHead = User::factory()->headOf(Department::factory()->create())->create();

        foreach ([$this->employee, $this->executive, $otherHead] as $user) {
            $this->actingAs($user)
                ->post(route('tickets.assign', $ticket), ['assigned_to' => $this->executive->id])
                ->assertForbidden();
        }
    }

    public function test_ticket_visibility_is_scoped_by_role(): void
    {
        $mine = Ticket::factory()->for($this->it)->for($this->employee, 'requester')->create();
        $someoneElses = Ticket::factory()->for($this->it)->create();
        $assigned = Ticket::factory()->assignedTo($this->executive)->create();

        $this->actingAs($this->employee)->get(route('tickets.show', $mine))->assertOk();
        $this->actingAs($this->employee)->get(route('tickets.show', $someoneElses))->assertForbidden();

        $this->actingAs($this->executive)->get(route('tickets.show', $assigned))->assertOk();
        $this->actingAs($this->executive)->get(route('tickets.show', $someoneElses))->assertForbidden();

        $this->actingAs($this->head)->get(route('tickets.show', $someoneElses))->assertOk();

        $this->assertEqualsCanonicalizing(
            [$mine->id],
            Ticket::visibleTo($this->employee)->pluck('id')->all(),
        );
        $this->assertEqualsCanonicalizing(
            [$mine->id, $someoneElses->id, $assigned->id],
            Ticket::visibleTo($this->head)->pluck('id')->all(),
        );
    }

    public function test_assigned_executive_works_and_resolves_the_ticket_then_requester_closes_it(): void
    {
        $ticket = Ticket::factory()->assignedTo($this->executive)->for($this->employee, 'requester')->create();

        $this->actingAs($this->executive)
            ->patch(route('tickets.status', $ticket), ['status' => 'resolved'])
            ->assertSessionHasErrors('note');

        $this->actingAs($this->executive)
            ->patch(route('tickets.status', $ticket), ['status' => 'resolved', 'note' => 'Replaced the RAM.'])
            ->assertSessionHasNoErrors();

        $ticket->refresh();
        $this->assertSame(TicketStatus::Resolved, $ticket->status);
        $this->assertNotNull($ticket->resolved_at);

        $this->actingAs($this->employee)->post(route('tickets.close', $ticket))->assertSessionHasNoErrors();
        $this->assertSame(TicketStatus::Closed, $ticket->fresh()->status);

        $this->actingAs($this->employee)
            ->post(route('tickets.reopen', $ticket), ['note' => 'It broke again.'])
            ->assertSessionHasNoErrors();
        $this->assertSame(TicketStatus::Assigned, $ticket->fresh()->status);
    }

    public function test_requester_cannot_change_working_status(): void
    {
        $ticket = Ticket::factory()->assignedTo($this->executive)->for($this->employee, 'requester')->create();

        $this->actingAs($this->employee)
            ->patch(route('tickets.status', $ticket), ['status' => 'resolved', 'note' => 'x'])
            ->assertForbidden();
    }

    public function test_internal_notes_are_hidden_from_the_requester(): void
    {
        $ticket = Ticket::factory()->assignedTo($this->executive)->for($this->employee, 'requester')->create();

        $this->actingAs($this->executive)->post(route('tickets.comments.store', $ticket), [
            'body' => 'Secret internal detail',
            'is_internal' => 1,
        ]);

        // A requester cannot create an internal note even if they send the flag.
        $this->actingAs($this->employee)->post(route('tickets.comments.store', $ticket), [
            'body' => 'Public reply from requester',
            'is_internal' => 1,
        ]);

        $this->assertTrue($ticket->comments()->where('body', 'Public reply from requester')->sole()->is_internal === false);

        $this->actingAs($this->employee)->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertDontSee('Secret internal detail')
            ->assertSee('Public reply from requester');

        $this->actingAs($this->head)->get(route('tickets.show', $ticket))
            ->assertSee('Secret internal detail');
    }

    public function test_executive_public_reply_moves_ticket_to_in_progress(): void
    {
        $ticket = Ticket::factory()->assignedTo($this->executive)->create();

        $this->actingAs($this->executive)->post(route('tickets.comments.store', $ticket), ['body' => 'Looking into it']);

        $this->assertSame(TicketStatus::InProgress, $ticket->fresh()->status);
    }

    public function test_head_can_transfer_ticket_to_another_department(): void
    {
        $hr = Department::factory()->create();
        $hrHead = User::factory()->headOf($hr)->create();
        $ticket = Ticket::factory()->assignedTo($this->executive)->create(['priority' => 'low']);

        Notification::fake();

        $this->actingAs($this->head)->patch(route('tickets.update', $ticket), [
            'priority' => 'low',
            'department_id' => $hr->id,
        ])->assertSessionHasNoErrors();

        $ticket->refresh();
        $this->assertSame($hr->id, $ticket->department_id);
        $this->assertNull($ticket->assigned_to);
        $this->assertSame(TicketStatus::Open, $ticket->status);
        Notification::assertSentTo($hrHead, TicketNotification::class);
    }

    public function test_admin_area_is_restricted_to_admins(): void
    {
        $this->actingAs($this->head)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($this->employee)->get(route('admin.departments.index'))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.users.index'))->assertOk();
    }

    public function test_inactive_users_cannot_sign_in(): void
    {
        $user = User::factory()->inactive()->create();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login'), ['email' => $this->employee->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->employee);
    }

    public function test_admin_creates_department_head_requires_a_department(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'New Head',
            'email' => 'new.head@example.com',
            'role' => 'head',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'is_active' => 1,
        ])->assertSessionHasErrors('department_id');
    }
}
