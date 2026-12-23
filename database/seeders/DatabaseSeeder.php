<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DatabaseSeeder extends Seeder
{
    /**
     * Departments, their categories, and the people who work in them.
     *
     * @var array<string, array{name: string, email: string, description: string, categories: array<int, string>, head: string, executives: array<int, string>}>
     */
    private array $departments = [
        'IT' => [
            'name' => 'Information Technology',
            'email' => 'it-support@company.test',
            'description' => 'Computers, printers, network, email, software and system access.',
            'categories' => ['Hardware', 'Software / Applications', 'Network & Internet', 'Email & Outlook', 'Access & Passwords', 'Printer & Scanner'],
            'head' => 'Rahul Mehta',
            'executives' => ['Ankit Sharma', 'Priya Nair', 'Vikram Singh'],
        ],
        'HR' => [
            'name' => 'Human Resources',
            'email' => 'hr@company.test',
            'description' => 'Leave, attendance, onboarding, policies and employee records.',
            'categories' => ['Leave & Attendance', 'Payroll Query', 'Onboarding', 'Policy Clarification', 'Employee Records'],
            'head' => 'Sneha Kapoor',
            'executives' => ['Neha Joshi', 'Arjun Rao'],
        ],
        'FIN' => [
            'name' => 'Finance & Accounts',
            'email' => 'finance@company.test',
            'description' => 'Reimbursements, invoices, vendor payments and salary queries.',
            'categories' => ['Reimbursement', 'Vendor Payment', 'Invoice', 'Salary & Tax'],
            'head' => 'Karan Malhotra',
            'executives' => ['Divya Iyer', 'Rohit Verma'],
        ],
        'ADM' => [
            'name' => 'Admin & Facilities',
            'email' => 'facilities@company.test',
            'description' => 'Office maintenance, seating, ID cards, housekeeping and travel desk.',
            'categories' => ['Maintenance & Repairs', 'ID & Access Cards', 'Seating', 'Housekeeping', 'Travel Desk'],
            'head' => 'Meera Pillai',
            'executives' => ['Suresh Kumar'],
        ],
    ];

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'System Administrator',
            'email' => 'admin@company.test',
            'designation' => 'Helpdesk Administrator',
        ]);

        $teams = [];

        foreach ($this->departments as $code => $config) {
            $department = Department::create([
                'name' => $config['name'],
                'code' => $code,
                'email' => $config['email'],
                'description' => $config['description'],
            ]);

            foreach ($config['categories'] as $category) {
                $department->categories()->create(['name' => $category]);
            }

            $prefix = strtolower($code);

            $head = User::factory()->headOf($department)->create([
                'name' => $config['head'],
                'email' => "{$prefix}.head@company.test",
                'designation' => 'Head of '.$config['name'],
            ]);

            $executives = collect($config['executives'])->values()->map(fn (string $name, int $i) => User::factory()->executiveOf($department)->create([
                'name' => $name,
                'email' => "{$prefix}.exec".($i + 1).'@company.test',
                'designation' => $config['name'].' Executive',
            ]));

            $teams[$code] = compact('department', 'head', 'executives');
        }

        $employees = collect([
            ['Aisha Khan', 'employee@company.test', 'Sales Manager', 'FIN'],
            ['Daniel Thomas', 'daniel@company.test', 'Marketing Executive', null],
            ['Pooja Desai', 'pooja@company.test', 'Business Analyst', null],
            ['Manoj Patil', 'manoj@company.test', 'Operations Lead', 'ADM'],
            ['Fatima Sheikh', 'fatima@company.test', 'Customer Success', null],
        ])->map(fn (array $e) => User::factory()->create([
            'name' => $e[0],
            'email' => $e[1],
            'designation' => $e[2],
            'role' => Role::Employee,
            'department_id' => $e[3] ? $teams[$e[3]]['department']->id : null,
        ]));

        $this->seedTickets($teams, $employees->all());
    }

    /**
     * @param  array<string, array{department: Department, head: User, executives: Collection<int, User>}>  $teams
     * @param  array<int, User>  $employees
     */
    private function seedTickets(array $teams, array $employees): void
    {
        $samples = [
            ['IT', 'Hardware', 'Laptop not turning on after Windows update', "My laptop installed updates last night and now it doesn't get past the logo screen. Asset tag: LT-0423.\n\nI have a client presentation at 3 PM today.", TicketPriority::High, TicketStatus::InProgress, 0, 0, 5],
            ['IT', 'Email & Outlook', 'Outlook keeps asking for password', 'Since this morning Outlook prompts for my password every few minutes, even after entering it correctly.', TicketPriority::Medium, TicketStatus::Assigned, 1, 1, 20],
            ['IT', 'Network & Internet', 'Wi-Fi down on 3rd floor', 'Nobody on the 3rd floor east wing can connect to CORP-WIFI. Wired connections work.', TicketPriority::Critical, TicketStatus::Open, null, 2, 2],
            ['IT', 'Access & Passwords', 'Need access to shared finance drive', 'Please grant me read access to \\\\fileserver\\finance\\reports for the quarterly review.', TicketPriority::Low, TicketStatus::Open, null, 0, 30],
            ['IT', 'Printer & Scanner', 'Printer on 2nd floor jamming', 'HP printer near the pantry jams on every second page.', TicketPriority::Low, TicketStatus::Resolved, 2, 3, 70],
            ['IT', 'Software / Applications', 'Install Power BI Desktop', 'I need Power BI Desktop installed for the new reporting project.', TicketPriority::Medium, TicketStatus::Closed, 0, 2, 120],
            ['IT', 'Hardware', 'Second monitor flickering', 'My external monitor flickers every few seconds. Tried another cable, same issue.', TicketPriority::Medium, TicketStatus::OnHold, 1, 4, 50],
            ['HR', 'Leave & Attendance', 'Leave balance incorrect', 'My leave balance shows 4 days but I should have 9 days remaining as per last month.', TicketPriority::Medium, TicketStatus::Assigned, 0, 0, 10],
            ['HR', 'Policy Clarification', 'Work from home policy for new joiners', 'Could you clarify whether the hybrid policy applies during probation?', TicketPriority::Low, TicketStatus::Open, null, 2, 6],
            ['FIN', 'Reimbursement', 'Travel reimbursement pending for 3 weeks', 'Claim #TR-2291 for the Mumbai client visit was submitted on the 2nd and is still pending.', TicketPriority::High, TicketStatus::InProgress, 0, 1, 40],
            ['FIN', 'Salary & Tax', 'Form 16 not received', 'I have not received my Form 16 for the last financial year.', TicketPriority::Medium, TicketStatus::Open, null, 4, 3],
            ['ADM', 'ID & Access Cards', 'Access card not working at main entrance', 'My access card stopped working at the main gate since yesterday.', TicketPriority::High, TicketStatus::Resolved, 0, 3, 26],
            ['ADM', 'Maintenance & Repairs', 'AC not cooling in conference room B', 'The AC in conference room B has not been cooling for two days.', TicketPriority::Medium, TicketStatus::Open, null, 1, 12],
        ];

        foreach ($samples as [$code, $categoryName, $subject, $description, $priority, $status, $execIndex, $employeeIndex, $hoursAgo]) {
            $team = $teams[$code];
            $requester = $employees[$employeeIndex];
            $createdAt = Carbon::now()->subHours($hoursAgo);
            $assignee = $execIndex === null ? null : $team['executives'][$execIndex] ?? $team['executives']->first();

            $ticket = Ticket::create([
                'subject' => $subject,
                'description' => $description,
                'department_id' => $team['department']->id,
                'category_id' => $team['department']->categories()->where('name', $categoryName)->value('id'),
                'priority' => $priority,
                'status' => $status,
                'requester_id' => $requester->id,
                'due_at' => $createdAt->copy()->addHours($priority->slaHours()),
            ]);

            $ticket->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();
            $this->activity($ticket, $requester, 'created', 'created the ticket', $createdAt);

            if ($assignee) {
                $assignedAt = $createdAt->copy()->addMinutes(25);
                $ticket->forceFill([
                    'assigned_to' => $assignee->id,
                    'assigned_by' => $team['head']->id,
                    'assigned_at' => $assignedAt,
                ])->saveQuietly();
                $this->activity($ticket, $team['head'], 'assigned', "assigned the ticket to {$assignee->name}", $assignedAt);
                $this->comment($ticket, $team['head'], 'Please pick this up on priority and keep the requester posted.', $assignedAt, internal: true);
            }

            if (in_array($status, [TicketStatus::InProgress, TicketStatus::OnHold, TicketStatus::Resolved, TicketStatus::Closed], true) && $assignee) {
                $at = $createdAt->copy()->addHour();
                $this->comment($ticket, $assignee, "Hi {$requester->name}, I'm looking into this now. I'll update you shortly.", $at);
                $this->comment($ticket, $requester, 'Thanks! Let me know if you need anything from my side.', $at->copy()->addMinutes(10));
                $this->activity($ticket, $assignee, 'status_changed', 'changed status from Assigned to In Progress', $at);
                $ticket->forceFill(['first_response_at' => $at])->saveQuietly();
            }

            if ($status === TicketStatus::OnHold) {
                $at = $createdAt->copy()->addHours(3);
                $this->comment($ticket, $assignee, 'A replacement monitor has been ordered. Putting this on hold until it arrives (expected in 2 days).', $at);
                $this->activity($ticket, $assignee, 'status_changed', 'changed status from In Progress to On Hold', $at);
            }

            if (in_array($status, [TicketStatus::Resolved, TicketStatus::Closed], true)) {
                $at = $createdAt->copy()->addHours(4);
                $this->comment($ticket, $assignee, 'This has been fixed. Please check and confirm everything works on your side.', $at);
                $this->activity($ticket, $assignee, 'status_changed', 'changed status from In Progress to Resolved', $at);
                $ticket->forceFill(['resolved_at' => $at, 'resolved_by' => $assignee->id])->saveQuietly();
            }

            if ($status === TicketStatus::Closed) {
                $at = $createdAt->copy()->addHours(6);
                $this->comment($ticket, $requester, 'Confirmed, working fine now. Thank you!', $at);
                $this->activity($ticket, $requester, 'status_changed', 'changed status from Resolved to Closed', $at);
                $ticket->forceFill(['closed_at' => $at])->saveQuietly();
            }
        }
    }

    private function comment(Ticket $ticket, User $user, string $body, Carbon $at, bool $internal = false): void
    {
        $comment = $ticket->comments()->create(['user_id' => $user->id, 'body' => $body, 'is_internal' => $internal]);
        $comment->forceFill(['created_at' => $at, 'updated_at' => $at])->saveQuietly();
    }

    private function activity(Ticket $ticket, User $user, string $action, string $description, Carbon $at): void
    {
        $activity = $ticket->logActivity($action, $description, $user);
        $activity->forceFill(['created_at' => $at, 'updated_at' => $at])->saveQuietly();
    }
}
