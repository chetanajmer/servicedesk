<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TicketStatusController extends Controller
{
    /**
     * Staff changing the working status (in progress, on hold, resolved, closed).
     */
    public function update(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('work', $ticket);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_map(fn (TicketStatus $s) => $s->value, TicketStatus::staffSelectable()))],
            'note' => [Rule::requiredIf(fn () => in_array($request->input('status'), ['resolved', 'on_hold'], true)), 'nullable', 'string', 'max:5000'],
        ], [
            'note.required' => 'Please add a short note (resolution summary or reason for hold) for the requester.',
        ]);

        $status = TicketStatus::from($data['status']);

        if ($status === $ticket->status) {
            return back()->with('info', "The ticket is already {$status->label()}.");
        }

        $this->transition($request, $ticket, $status, $data['note'] ?? null);

        return back()->with('success', "Ticket marked as {$status->label()}.");
    }

    /**
     * The requester closes their own ticket.
     */
    public function close(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('close', $ticket);

        $data = $request->validate(['note' => ['nullable', 'string', 'max:5000']]);

        $this->transition($request, $ticket, TicketStatus::Closed, $data['note'] ?? null);

        return back()->with('success', 'Ticket closed. Thank you for your feedback!');
    }

    /**
     * Reopen a resolved or closed ticket (requester or department head).
     */
    public function reopen(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('reopen', $ticket);

        $data = $request->validate([
            'note' => ['required', 'string', 'max:5000'],
        ], [
            'note.required' => 'Please explain why the ticket is being reopened.',
        ]);

        $status = $ticket->assigned_to ? TicketStatus::Assigned : TicketStatus::Open;

        $this->transition($request, $ticket, $status, $data['note'], 'reopened');

        return back()->with('success', 'Ticket reopened.');
    }

    private function transition(Request $request, Ticket $ticket, TicketStatus $status, ?string $note, ?string $action = null): void
    {
        $user = $request->user();
        $from = $ticket->status;

        $wasResolved = $ticket->resolved_at !== null;
        $byStaff = $user->id !== $ticket->requester_id;

        $ticket->status = $status;
        $ticket->resolved_at = match ($status) {
            TicketStatus::Resolved => now(),
            TicketStatus::Closed => $ticket->resolved_at ?? now(),
            default => null,
        };
        $ticket->closed_at = $status === TicketStatus::Closed ? now() : null;

        // Reporting: who gets credit for clearing the ticket.
        if ($status === TicketStatus::Resolved) {
            $ticket->resolved_by = $user->id;
        } elseif ($status === TicketStatus::Closed && ! $wasResolved) {
            $ticket->resolved_by = $byStaff ? $user->id : null;
        }

        if ($action === 'reopened') {
            $ticket->reopen_count++;
        }

        if (filled($note) && $byStaff && $ticket->first_response_at === null) {
            $ticket->first_response_at = now();
        }

        $ticket->save();

        $ticket->logActivity(
            $action ?? 'status_changed',
            $action === 'reopened'
                ? 'reopened the ticket'
                : "changed status from {$from->label()} to {$status->label()}",
        );

        if (filled($note)) {
            $ticket->comments()->create([
                'user_id' => $user->id,
                'body' => $note,
                'is_internal' => false,
            ]);
        }

        $message = $action === 'reopened'
            ? "{$user->name} reopened the ticket."
            : "{$user->name} changed the status to {$status->label()}.";

        if (filled($note)) {
            $message .= ' "'.str($note)->limit(200).'"';
        }

        $recipients = [$ticket->requester, $ticket->assignee];

        if ($action === 'reopened' && ! $ticket->assignee) {
            $recipients = [...$recipients, ...$ticket->department->heads()->get()];
        }

        $ticket->notifyUsers($recipients, "Ticket {$status->label()}", $message, 'status');
    }
}
