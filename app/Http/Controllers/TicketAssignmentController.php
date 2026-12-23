<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TicketAssignmentController extends Controller
{
    /**
     * Assign (or reassign) a ticket to an executive of the ticket's department.
     */
    public function __invoke(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('manage', $ticket);

        $data = $request->validate([
            'assigned_to' => [
                'required',
                Rule::exists('users', 'id')
                    ->where('department_id', $ticket->department_id)
                    ->where('is_active', true)
                    ->whereIn('role', ['executive', 'head']),
            ],
            'note' => ['nullable', 'string', 'max:2000'],
        ], [
            'assigned_to.exists' => 'Tickets can only be assigned to active members of the '.$ticket->department->name.' department.',
        ]);

        $assignee = User::findOrFail($data['assigned_to']);

        if ($assignee->id === $ticket->assigned_to) {
            return back()->with('info', "This ticket is already assigned to {$assignee->name}.");
        }

        $previous = $ticket->assignee;
        $actor = $request->user();

        $ticket->fill([
            'assigned_to' => $assignee->id,
            'assigned_by' => $actor->id,
            'assigned_at' => now(),
        ]);

        if (in_array($ticket->status, [TicketStatus::Open, TicketStatus::Resolved, TicketStatus::Closed], true)) {
            $ticket->status = TicketStatus::Assigned;
            $ticket->resolved_at = null;
            $ticket->closed_at = null;
        }

        $ticket->save();

        $ticket->logActivity(
            $previous ? 'reassigned' : 'assigned',
            $previous ? "reassigned the ticket from {$previous->name} to {$assignee->name}" : "assigned the ticket to {$assignee->name}",
        );

        if (filled($data['note'] ?? null)) {
            $ticket->comments()->create([
                'user_id' => $actor->id,
                'body' => $data['note'],
                'is_internal' => true,
            ]);
        }

        $ticket->notifyUsers(
            [$assignee],
            'Ticket assigned to you',
            "{$actor->name} assigned you a {$ticket->priority->label()} priority ticket.".(filled($data['note'] ?? null) ? " Note: {$data['note']}" : ''),
            'assigned',
        );

        $ticket->notifyUsers(
            [$ticket->requester],
            'Your ticket has been assigned',
            "Your ticket is now being handled by {$assignee->name} ({$ticket->department->name}).",
            'status',
        );

        if ($previous) {
            $ticket->notifyUsers([$previous], 'Ticket reassigned', "This ticket was reassigned to {$assignee->name}.", 'assigned');
        }

        return back()->with('success', "Ticket assigned to {$assignee->name}.");
    }
}
