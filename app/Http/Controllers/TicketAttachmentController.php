<?php

namespace App\Http\Controllers;

use App\Models\TicketAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TicketAttachmentController extends Controller
{
    public function __invoke(Request $request, TicketAttachment $attachment): StreamedResponse
    {
        Gate::authorize('view', $attachment->ticket);

        if ($attachment->comment?->is_internal) {
            Gate::authorize('viewInternalNotes', $attachment->ticket);
        }

        abort_unless(Storage::disk(TicketAttachment::DISK)->exists($attachment->path), 404);

        return Storage::disk(TicketAttachment::DISK)->download($attachment->path, $attachment->original_name);
    }
}
