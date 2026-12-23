<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Number;

#[Fillable(['ticket_id', 'ticket_comment_id', 'user_id', 'original_name', 'path', 'mime_type', 'size'])]
class TicketAttachment extends Model
{
    /** Disk the attachments are stored on (private, never publicly served). */
    public const DISK = 'local';

    /**
     * @return BelongsTo<Ticket, $this>
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /**
     * @return BelongsTo<TicketComment, $this>
     */
    public function comment(): BelongsTo
    {
        return $this->belongsTo(TicketComment::class, 'ticket_comment_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function humanSize(): string
    {
        return Number::fileSize($this->size, precision: 1);
    }

    /**
     * Store uploaded files against a ticket (and optionally a comment).
     *
     * @param  array<int, UploadedFile>  $files
     */
    public static function storeFor(Ticket $ticket, array $files, User $user, ?TicketComment $comment = null): void
    {
        foreach ($files as $file) {
            $ticket->attachments()->create([
                'ticket_comment_id' => $comment?->id,
                'user_id' => $user->id,
                'original_name' => $file->getClientOriginalName(),
                'path' => $file->store("tickets/{$ticket->id}", self::DISK),
                'mime_type' => $file->getClientMimeType(),
                'size' => $file->getSize(),
            ]);
        }
    }
}
