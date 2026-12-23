<?php

namespace App\Models;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Notifications\TicketNotification;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Notification;
use Throwable;

use function Illuminate\Support\defer;

#[Fillable([
    'subject', 'description', 'department_id', 'category_id', 'priority', 'status',
    'requester_id', 'assigned_to', 'assigned_by', 'assigned_at', 'due_at', 'resolved_at', 'closed_at',
    'resolved_by', 'first_response_at', 'reopen_count',
])]
class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority' => TicketPriority::class,
            'status' => TicketStatus::class,
            'assigned_at' => 'datetime',
            'due_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
            'first_response_at' => 'datetime',
            'reopen_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Ticket $ticket): void {
            $priority = $ticket->priority instanceof TicketPriority
                ? $ticket->priority
                : TicketPriority::from($ticket->priority ?? TicketPriority::Medium->value);

            $ticket->due_at ??= now()->addHours($priority->slaHours());
        });

        static::created(function (Ticket $ticket): void {
            $code = $ticket->department()->value('code') ?? 'TKT';
            $ticket->ticket_number = sprintf('%s-%06d', strtoupper($code), $ticket->id);
            $ticket->saveQuietly();
        });
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    /**
     * The staff member credited with clearing the ticket.
     *
     * @return BelongsTo<User, $this>
     */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function metSla(): ?bool
    {
        return $this->resolved_at === null || $this->due_at === null ? null : $this->resolved_at->lte($this->due_at);
    }

    /**
     * @return HasMany<TicketComment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class)->oldest();
    }

    /**
     * @return HasMany<TicketAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class);
    }

    /**
     * @return HasMany<TicketActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(TicketActivity::class)->latest('id');
    }

    public function isOverdue(): bool
    {
        return $this->status->isActive() && $this->due_at !== null && $this->due_at->isPast();
    }

    public function logActivity(string $action, string $description, ?User $user = null): TicketActivity
    {
        return $this->activities()->create([
            'user_id' => $user?->id ?? auth()->id(),
            'action' => $action,
            'description' => $description,
        ]);
    }

    /**
     * Notify the given users about this ticket, skipping the user who performed the action.
     *
     * In-app notifications are stored immediately (they drive the live alert and ring);
     * email goes out after the response is sent, so a slow or failing SMTP server
     * never delays or breaks the user's action.
     *
     * @param  iterable<int, User|null>  $recipients
     * @param  string  $event  One of the keys in config('helpdesk.events').
     */
    public function notifyUsers(iterable $recipients, string $title, string $message, string $event = 'status'): void
    {
        $actorId = auth()->id();

        $users = collect($recipients)
            ->filter()
            ->unique('id')
            ->reject(fn (User $user) => $user->id === $actorId || ! $user->is_active)
            ->values();

        if ($users->isEmpty()) {
            return;
        }

        $notification = new TicketNotification($this, $title, $message, $event);

        Notification::sendNow($users, $notification, ['database']);

        if (Setting::mailEnabledFor($event)) {
            defer(function () use ($users, $notification): void {
                try {
                    Notification::sendNow($users, $notification, ['mail']);
                } catch (Throwable $e) {
                    report($e);
                }
            });
        }
    }

    /**
     * Limit the query to the tickets the given user is allowed to see.
     *
     * @param  Builder<Ticket>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isAdmin()) {
            return;
        }

        $query->where(function (Builder $query) use ($user): void {
            $query->where('requester_id', $user->id);

            if ($user->isDepartmentHead()) {
                $query->orWhere('department_id', $user->department_id);
            }

            if ($user->isExecutive()) {
                $query->orWhere('assigned_to', $user->id);
            }
        });
    }

    /**
     * @param  Builder<Ticket>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereIn('status', array_map(fn (TicketStatus $s) => $s->value, TicketStatus::active()));
    }

    /**
     * @param  Builder<Ticket>  $query
     */
    public function scopeOverdue(Builder $query): void
    {
        $query->active()->whereNotNull('due_at')->where('due_at', '<', now());
    }
}
