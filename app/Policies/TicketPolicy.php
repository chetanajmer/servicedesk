<?php

namespace App\Policies;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    /**
     * Every signed-in user can list tickets; the list itself is scoped with Ticket::visibleTo().
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Requesters see their own tickets, assignees see what is assigned to them,
     * department heads see everything in their department, admins see everything.
     */
    public function view(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin()
            || $ticket->requester_id === $user->id
            || $ticket->assigned_to === $user->id
            || $user->isHeadOf($ticket->department_id);
    }

    public function create(User $user): bool
    {
        return $user->is_active;
    }

    /**
     * Assign / reassign, change priority, category or department: the department head (or an admin).
     */
    public function manage(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin() || $user->isHeadOf($ticket->department_id);
    }

    /**
     * Change the working status of a ticket: whoever manages it, or the executive it is assigned to.
     */
    public function work(User $user, Ticket $ticket): bool
    {
        return $this->manage($user, $ticket)
            || ($ticket->assigned_to === $user->id && $user->isStaff());
    }

    public function comment(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket) && $ticket->status !== TicketStatus::Closed;
    }

    /**
     * Internal notes are only visible to, and writable by, the staff working the ticket.
     */
    public function addInternalNote(User $user, Ticket $ticket): bool
    {
        return $this->work($user, $ticket);
    }

    public function viewInternalNotes(User $user, Ticket $ticket): bool
    {
        return $this->work($user, $ticket);
    }

    /**
     * The requester may close their own ticket at any time (e.g. the problem went away).
     */
    public function close(User $user, Ticket $ticket): bool
    {
        return $ticket->requester_id === $user->id && $ticket->status !== TicketStatus::Closed;
    }

    /**
     * A resolved or closed ticket can be reopened by its requester or by whoever manages it.
     */
    public function reopen(User $user, Ticket $ticket): bool
    {
        return ! $ticket->status->isActive()
            && ($ticket->requester_id === $user->id || $this->manage($user, $ticket));
    }
}
