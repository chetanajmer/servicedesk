<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class TicketCommentController extends Controller
{
    public function store(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('comment', $ticket);

        $user = $request->user();

        $data = $request->validate([
            'body' => ['required', 'string', 'max:10000'],
            'is_internal' => ['sometimes', 'boolean'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'max:10240', 'mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,csv,txt,log,zip'],
        ]);

        $internal = $request->boolean('is_internal') && $user->can('addInternalNote', $ticket);

        $comment = DB::transaction(function () use ($ticket, $user, $data, $internal, $request) {
            $comment = $ticket->comments()->create([
                'user_id' => $user->id,
                'body' => $data['body'],
                'is_internal' => $internal,
            ]);

            TicketAttachment::storeFor($ticket, $request->file('attachments', []), $user, $comment);

            // An assignee replying publicly on a freshly assigned ticket means work has started.
            if (! $internal && $ticket->assigned_to === $user->id && $ticket->status === TicketStatus::Assigned) {
                $ticket->update(['status' => TicketStatus::InProgress]);
                $ticket->logActivity('status_changed', 'changed status from Assigned to In Progress');
            }

            // Reporting: first public reply from someone other than the requester.
            if (! $internal && $user->id !== $ticket->requester_id && $ticket->first_response_at === null) {
                $ticket->update(['first_response_at' => now()]);
            }

            $ticket->touch();

            return $comment;
        });

        $excerpt = '"'.str($comment->body)->limit(200).'"';

        if ($internal) {
            $ticket->notifyUsers(
                [$ticket->assignee, ...$ticket->department->heads()->get()],
                'New internal note',
                "{$user->name} added an internal note: {$excerpt}",
                'reply',
            );
        } else {
            $ticket->notifyUsers(
                [$ticket->requester, $ticket->assignee],
                'New reply on your ticket',
                "{$user->name} replied: {$excerpt}",
                'reply',
            );
        }

        return redirect()->to(route('tickets.show', $ticket).'#comment-'.$comment->id)
            ->with('success', $internal ? 'Internal note added.' : 'Reply posted.');
    }
}
