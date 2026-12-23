<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_pages_render_for_permitted_roles(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@company.test')->sole();
        $head = User::where('email', 'it.head@company.test')->sole();
        $executive = User::where('email', 'it.exec1@company.test')->sole();

        foreach (['7d', '30d', '90d', 'this_month', 'last_month', 'this_year'] as $period) {
            $this->actingAs($admin)->get(route('reports.index', ['period' => $period]))->assertOk()->assertSee('Team performance');
        }
        $this->actingAs($admin)->get(route('reports.index', ['period' => 'custom', 'from' => now()->subYear()->toDateString(), 'to' => now()->toDateString(), 'sort' => 'sla', 'direction' => 'asc']))->assertOk();
        $this->actingAs($admin)->get(route('reports.index', ['department' => $head->department_id]))->assertOk()->assertSee($head->department->name);

        $this->actingAs($head)->get(route('reports.index'))->assertOk()->assertSee($executive->name);
        $this->actingAs($head)->get(route('reports.people', $executive))->assertOk()->assertSee($executive->name);
        $this->actingAs($executive)->get(route('reports.people', $executive))->assertOk()->assertSee('My performance');
    }

    public function test_access_rules(): void
    {
        $it = Department::factory()->create();
        $hr = Department::factory()->create();
        $itHead = User::factory()->headOf($it)->create();
        $itExec = User::factory()->executiveOf($it)->create();
        $hrExec = User::factory()->executiveOf($hr)->create();
        $employee = User::factory()->create();

        $this->actingAs($employee)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($itExec)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($itExec)->get(route('reports.people', $hrExec))->assertForbidden();
        $this->actingAs($itHead)->get(route('reports.people', $hrExec))->assertForbidden();
        $this->actingAs($itExec)->get(route('reports.export', ['type' => 'people']))->assertForbidden();
        $this->actingAs($itExec)->get(route('reports.export', ['type' => 'tickets', 'person' => $itExec->id]))->assertOk();
    }

    public function test_cleared_tickets_are_credited_to_the_person_who_resolved_them(): void
    {
        $it = Department::factory()->create();
        $head = User::factory()->headOf($it)->create();
        $alice = User::factory()->executiveOf($it)->create(['name' => 'Alice Exec']);
        $bob = User::factory()->executiveOf($it)->create(['name' => 'Bob Exec']);
        $requester = User::factory()->create();

        $tickets = Ticket::factory()->count(3)->assignedTo($alice)->for($requester, 'requester')->create(['priority' => 'low']);
        Ticket::factory()->assignedTo($bob)->for($requester, 'requester')->create();

        foreach ($tickets->take(2) as $ticket) {
            $this->actingAs($alice)->post(route('tickets.comments.store', $ticket), ['body' => 'On it']);
            $this->actingAs($alice)->patch(route('tickets.status', $ticket), ['status' => 'resolved', 'note' => 'Fixed']);
        }

        $first = $tickets->first()->fresh();
        $this->assertSame($alice->id, $first->resolved_by);
        $this->assertNotNull($first->first_response_at);

        // Requester reopens one: it counts as a reopen against Alice.
        $this->actingAs($requester)->post(route('tickets.reopen', $first), ['note' => 'Still broken']);
        $this->assertSame(1, $first->fresh()->reopen_count);
        $this->assertSame(TicketStatus::Assigned, $first->fresh()->status);

        $response = $this->actingAs($head)->get(route('reports.index', ['period' => '7d']))->assertOk();
        $people = $response->viewData('people')->keyBy(fn ($row) => $row['user']->name);

        $this->assertSame(1, $people['Alice Exec']['resolved']); // 2 resolved, 1 reopened → 1 currently cleared in period
        $this->assertSame(3, $people['Alice Exec']['assigned']);
        $this->assertSame(2, $people['Alice Exec']['active']);
        $this->assertSame(1, $people['Alice Exec']['reopened']);
        $this->assertSame(100, $people['Alice Exec']['sla']);
        $this->assertSame(0, $people['Bob Exec']['resolved']);
        $this->assertSame(1, $people['Bob Exec']['active']);
    }

    public function test_requester_closing_their_own_ticket_does_not_credit_anyone(): void
    {
        $it = Department::factory()->create();
        $exec = User::factory()->executiveOf($it)->create();
        $requester = User::factory()->create();
        $ticket = Ticket::factory()->assignedTo($exec)->for($requester, 'requester')->create();

        $this->actingAs($requester)->post(route('tickets.close', $ticket));

        $this->assertNull($ticket->fresh()->resolved_by);
        $this->assertNotNull($ticket->fresh()->resolved_at);
    }

    public function test_csv_exports_download(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@company.test')->sole();

        foreach (['departments', 'people', 'tickets'] as $type) {
            $response = $this->actingAs($admin)->get(route('reports.export', ['type' => $type, 'period' => 'this_year']));
            $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
            $csv = $response->streamedContent();
            $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
            $this->assertGreaterThan(1, substr_count($csv, "\n"), "{$type} export has rows");
        }

        $this->assertStringContainsString('IT-000001', $this->actingAs($admin)->get(route('reports.export', ['type' => 'tickets', 'period' => 'this_year']))->streamedContent());
    }
}
