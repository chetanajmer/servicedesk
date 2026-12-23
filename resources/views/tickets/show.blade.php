@php
    use App\Enums\TicketStatus;
    $user = auth()->user();
@endphp

<x-layouts.app :title="$ticket->ticket_number">
    {{-- Header --}}
    <div class="mb-6">
        <a href="{{ route('tickets.index') }}" class="inline-flex items-center gap-1 text-sm text-slate-500 hover:text-slate-700"><x-icon name="chevron-left" class="size-4" /> Tickets</a>
        <div class="mt-2 flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-medium tabular-nums text-sm text-slate-500">{{ $ticket->ticket_number }}</span>
                    <x-status-badge :status="$ticket->status" />
                    <x-priority-badge :priority="$ticket->priority" />
                    @if ($ticket->isOverdue())
                        <x-badge color="bg-red-50 text-red-700 ring-red-600/20"><x-icon name="clock" class="size-3.5" /> SLA breached</x-badge>
                    @endif
                </div>
                <h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-900">{{ $ticket->subject }}</h1>
                <p class="mt-1 text-sm text-slate-500">Raised by <span class="font-medium text-slate-700">{{ $ticket->requester->name }}</span> {{ $ticket->created_at->diffForHumans() }} · {{ $ticket->department->name }}{{ $ticket->category ? ' › '.$ticket->category->name : '' }}</p>
            </div>

            <div class="flex flex-wrap gap-2">
                @can('close', $ticket)
                    @if ($ticket->status === TicketStatus::Resolved)
                        <form method="POST" action="{{ route('tickets.close', $ticket) }}">
                            @csrf
                            <button class="btn btn-success"><x-icon name="check" class="size-4" /> Confirm fixed & close</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('tickets.close', $ticket) }}" data-confirm="Close this ticket? Use this if the problem is no longer happening.">
                            @csrf
                            <button class="btn btn-secondary"><x-icon name="x" class="size-4" /> Close ticket</button>
                        </form>
                    @endif
                @endcan
            </div>
        </div>
    </div>

    @if ($ticket->status === TicketStatus::Resolved && $ticket->requester_id === $user->id)
        <div class="mb-6 flex items-start gap-3 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-inset ring-emerald-600/20">
            <x-icon name="check-circle" class="mt-0.5" />
            <p>The team has marked this ticket as <strong>resolved</strong>. If everything works, please confirm and close it. If not, reopen it below with details.</p>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Main column --}}
        <div class="space-y-6 lg:col-span-2">
            <article class="card">
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                    <x-avatar :user="$ticket->requester" />
                    <div class="text-sm">
                        <p class="font-medium text-slate-900">{{ $ticket->requester->name }}</p>
                        <p class="text-xs text-slate-500">{{ $ticket->created_at->format('j M Y, H:i') }}</p>
                    </div>
                </div>
                <div class="whitespace-pre-line px-5 py-5 text-sm leading-relaxed text-slate-700">{{ $ticket->description }}</div>
                @if ($ticket->attachments->isNotEmpty())
                    <div class="border-t border-slate-100 px-5 py-4">
                        @include('tickets.partials.attachments', ['attachments' => $ticket->attachments])
                    </div>
                @endif
            </article>

            {{-- Conversation / activity tabs --}}
            <div class="card" data-tabs>
                <div class="flex gap-1 border-b border-slate-100 px-3">
                    <button type="button" data-tab="conversation" aria-selected="true" class="-mb-px border-b-2 border-transparent px-3 py-3 text-sm font-medium text-slate-500 aria-selected:border-indigo-600 aria-selected:text-indigo-600">
                        Conversation <span class="ml-1 rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600">{{ $comments->count() }}</span>
                    </button>
                    <button type="button" data-tab="activity" aria-selected="false" class="-mb-px border-b-2 border-transparent px-3 py-3 text-sm font-medium text-slate-500 aria-selected:border-indigo-600 aria-selected:text-indigo-600">
                        Activity log
                    </button>
                </div>

                <div data-tab-panel="conversation">
                    @if ($comments->isEmpty())
                        <x-empty-state icon="chat" title="No replies yet" description="Updates from the team and your replies will appear here." />
                    @else
                        <ul class="divide-y divide-slate-100">
                            @foreach ($comments as $comment)
                                <li id="comment-{{ $comment->id }}" @class(['px-5 py-4', 'bg-amber-50/60' => $comment->is_internal])>
                                    <div class="flex gap-3">
                                        <x-avatar :user="$comment->user" />
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2 text-sm">
                                                <span class="font-medium text-slate-900">{{ $comment->user->name }}</span>
                                                @if ($comment->user->isStaff() && $comment->user_id !== $ticket->requester_id)
                                                    <x-badge :color="$comment->user->role->color()">{{ $comment->user->role === \App\Enums\Role::Admin ? 'Admin' : 'Support' }}</x-badge>
                                                @endif
                                                @if ($comment->is_internal)
                                                    <x-badge color="bg-amber-100 text-amber-800 ring-amber-600/20"><x-icon name="lock" class="size-3" /> Internal note</x-badge>
                                                @endif
                                                <span class="text-xs text-slate-400" title="{{ $comment->created_at->format('j M Y, H:i') }}">{{ $comment->created_at->diffForHumans() }}</span>
                                            </div>
                                            <div class="mt-1.5 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $comment->body }}</div>
                                            @if ($comment->attachments->isNotEmpty())
                                                <div class="mt-3">@include('tickets.partials.attachments', ['attachments' => $comment->attachments])</div>
                                            @endif
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    {{-- Reply form --}}
                    @can('comment', $ticket)
                        <form method="POST" action="{{ route('tickets.comments.store', $ticket) }}" enctype="multipart/form-data" class="border-t border-slate-100 bg-slate-50/50 p-5">
                            @csrf
                            <label for="body" class="sr-only">Reply</label>
                            <textarea id="body" name="body" rows="4" required class="form-input" placeholder="Write a reply…">{{ old('body') }}</textarea>
                            <ul id="reply-files" class="mt-2 space-y-1 text-xs text-slate-600"></ul>
                            <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                                <div class="flex items-center gap-4">
                                    <label class="inline-flex cursor-pointer items-center gap-1.5 text-sm text-slate-600 hover:text-slate-900">
                                        <x-icon name="paperclip" class="size-4" /> Attach
                                        <input type="file" name="attachments[]" multiple class="sr-only" data-file-input="#reply-files">
                                    </label>
                                    @can('addInternalNote', $ticket)
                                        <label class="inline-flex items-center gap-2 text-sm text-slate-600">
                                            <input type="checkbox" name="is_internal" value="1" class="size-4 rounded border-slate-300 text-amber-600 focus:ring-amber-600">
                                            <x-icon name="lock" class="size-4" /> Internal note (hidden from requester)
                                        </label>
                                    @endcan
                                </div>
                                <button class="btn btn-primary">Post reply</button>
                            </div>
                        </form>
                    @else
                        <div class="border-t border-slate-100 bg-slate-50 px-5 py-4 text-sm text-slate-500">
                            This ticket is closed. @can('reopen', $ticket) Reopen it to continue the conversation. @endcan
                        </div>
                    @endcan
                </div>

                <div data-tab-panel="activity" class="hidden px-5 py-5">
                    <ul class="space-y-5">
                        @foreach ($ticket->activities as $activity)
                            <li class="relative flex gap-3 text-sm">
                                <span class="mt-1 flex size-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-500">
                                    <x-icon :name="match ($activity->action) { 'created' => 'plus', 'assigned', 'reassigned' => 'user-plus', 'reopened' => 'arrow-path', 'updated' => 'pencil', default => 'clock' }" class="size-3.5" />
                                </span>
                                <div>
                                    <p class="text-slate-700"><span class="font-medium text-slate-900">{{ $activity->user?->name ?? 'System' }}</span> {{ $activity->description }}</p>
                                    <p class="text-xs text-slate-400">{{ $activity->created_at->format('j M Y, H:i') }} · {{ $activity->created_at->diffForHumans() }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>

        {{-- Sidebar --}}
        <aside class="space-y-6">
            <section class="card">
                <div class="card-header"><h2 class="card-title">Details</h2></div>
                <dl class="divide-y divide-slate-100 text-sm">
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <dt class="text-slate-500">Assigned to</dt>
                        <dd class="text-right">
                            @if ($ticket->assignee)
                                <span class="inline-flex items-center gap-2 font-medium text-slate-900"><x-avatar :user="$ticket->assignee" size="size-6 text-[10px]" /> {{ $ticket->assignee->name }}</span>
                            @else
                                <span class="italic text-slate-400">Not assigned yet</span>
                            @endif
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4 px-5 py-3"><dt class="text-slate-500">Department</dt><dd class="font-medium text-slate-900">{{ $ticket->department->name }}</dd></div>
                    <div class="flex justify-between gap-4 px-5 py-3"><dt class="text-slate-500">Category</dt><dd class="text-slate-900">{{ $ticket->category?->name ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-4 px-5 py-3">
                        <dt class="text-slate-500">Requester</dt>
                        <dd class="text-right">
                            <p class="font-medium text-slate-900">{{ $ticket->requester->name }}</p>
                            <p class="text-xs text-slate-500">{{ collect([$ticket->requester->designation, $ticket->requester->department?->name])->filter()->implode(' · ') }}</p>
                            <p class="text-xs text-slate-500">{{ $ticket->requester->email }}{{ $ticket->requester->phone ? ' · '.$ticket->requester->phone : '' }}</p>
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4 px-5 py-3"><dt class="text-slate-500">Created</dt><dd class="text-slate-900">{{ $ticket->created_at->format('j M Y, H:i') }}</dd></div>
                    <div class="flex justify-between gap-4 px-5 py-3">
                        <dt class="text-slate-500">Due (SLA {{ $ticket->priority->slaHours() }}h)</dt>
                        <dd @class(['font-medium text-red-600' => $ticket->isOverdue(), 'text-slate-900' => ! $ticket->isOverdue()])>{{ $ticket->due_at?->format('j M Y, H:i') ?? '—' }}</dd>
                    </div>
                    @if ($ticket->assigned_at)
                        <div class="flex justify-between gap-4 px-5 py-3"><dt class="text-slate-500">Assigned</dt><dd class="text-right text-slate-900">{{ $ticket->assigned_at->format('j M Y, H:i') }}<span class="block text-xs text-slate-500">by {{ $ticket->assigner?->name }}</span></dd></div>
                    @endif
                    @if ($ticket->resolved_at)
                        <div class="flex justify-between gap-4 px-5 py-3"><dt class="text-slate-500">Resolved</dt><dd class="text-slate-900">{{ $ticket->resolved_at->format('j M Y, H:i') }}</dd></div>
                    @endif
                    @if ($ticket->closed_at)
                        <div class="flex justify-between gap-4 px-5 py-3"><dt class="text-slate-500">Closed</dt><dd class="text-slate-900">{{ $ticket->closed_at->format('j M Y, H:i') }}</dd></div>
                    @endif
                </dl>
            </section>

            @if ($canManage && $ticket->status !== TicketStatus::Closed)
                <section class="card p-5">
                    <h2 class="card-title flex items-center gap-2"><x-icon name="user-plus" class="size-4 text-indigo-600" /> {{ $ticket->assignee ? 'Reassign ticket' : 'Assign ticket' }}</h2>
                    @if ($assignees->isEmpty())
                        <p class="mt-3 text-sm text-slate-500">No active executives in {{ $ticket->department->name }}. Ask an administrator to add them.</p>
                    @else
                        <form method="POST" action="{{ route('tickets.assign', $ticket) }}" class="mt-4 space-y-3">
                            @csrf
                            <select name="assigned_to" required class="form-input">
                                <option value="">Select a team member…</option>
                                @foreach ($assignees as $member)
                                    <option value="{{ $member->id }}" @selected($ticket->assigned_to === $member->id)>{{ $member->name }}{{ $member->isDepartmentHead() ? ' (Head)' : '' }}{{ $member->designation ? ' — '.$member->designation : '' }}</option>
                                @endforeach
                            </select>
                            <textarea name="note" rows="2" class="form-input" placeholder="Instructions for the executive (internal, optional)"></textarea>
                            <button class="btn btn-primary w-full">{{ $ticket->assignee ? 'Reassign' : 'Assign' }}</button>
                        </form>
                    @endif
                </section>
            @endif

            @if ($canWork && $ticket->status !== TicketStatus::Closed)
                <section class="card p-5">
                    <h2 class="card-title flex items-center gap-2"><x-icon name="arrow-path" class="size-4 text-indigo-600" /> Update status</h2>
                    <form method="POST" action="{{ route('tickets.status', $ticket) }}" class="mt-4 space-y-3">
                        @csrf
                        @method('PATCH')
                        <select name="status" required class="form-input">
                            @foreach (TicketStatus::staffSelectable() as $status)
                                <option value="{{ $status->value }}" @selected($ticket->status === $status) @disabled($ticket->status === $status)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                        <textarea name="note" rows="3" class="form-input" placeholder="Note for the requester (required when resolving or putting on hold)"></textarea>
                        <button class="btn btn-primary w-full">Update status</button>
                    </form>
                </section>
            @endif

            @if ($canManage)
                <section class="card p-5">
                    <h2 class="card-title flex items-center gap-2"><x-icon name="pencil" class="size-4 text-indigo-600" /> Triage</h2>
                    <form method="POST" action="{{ route('tickets.update', $ticket) }}" class="mt-4 space-y-3" data-confirm="Save changes? Transferring to another department will unassign the ticket.">
                        @csrf
                        @method('PATCH')
                        <x-field label="Priority" for="triage_priority">
                            <select id="triage_priority" name="priority" class="form-input">
                                @foreach (\App\Enums\TicketPriority::cases() as $priority)
                                    <option value="{{ $priority->value }}" @selected($ticket->priority === $priority)>{{ $priority->label() }} ({{ $priority->slaHours() }}h SLA)</option>
                                @endforeach
                            </select>
                        </x-field>
                        <x-field label="Department" for="triage_department">
                            <select id="triage_department" name="department_id" class="form-input">
                                @foreach ($departments as $department)
                                    <option value="{{ $department->id }}" @selected($ticket->department_id === $department->id)>{{ $department->name }}</option>
                                @endforeach
                            </select>
                        </x-field>
                        <x-field label="Category" for="triage_category">
                            <select id="triage_category" name="category_id" class="form-input">
                                <option value="">—</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected($ticket->category_id === $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </x-field>
                        <p class="text-xs text-slate-500">Changing the department transfers the ticket; its category and assignee are cleared.</p>
                        <button class="btn btn-secondary w-full">Save changes</button>
                    </form>
                </section>
            @endif

            @can('reopen', $ticket)
                <section class="card p-5">
                    <h2 class="card-title flex items-center gap-2"><x-icon name="arrow-path" class="size-4 text-amber-600" /> Still having the problem?</h2>
                    <form method="POST" action="{{ route('tickets.reopen', $ticket) }}" class="mt-4 space-y-3">
                        @csrf
                        <textarea name="note" rows="3" required class="form-input" placeholder="Explain what is still not working…"></textarea>
                        <button class="btn btn-secondary w-full">Reopen ticket</button>
                    </form>
                </section>
            @endcan
        </aside>
    </div>
</x-layouts.app>
