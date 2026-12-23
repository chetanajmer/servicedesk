<ul class="flex flex-wrap gap-2">
    @foreach ($attachments as $attachment)
        <li>
            <a href="{{ route('attachments.download', $attachment) }}" class="inline-flex max-w-64 items-center gap-2 rounded-lg bg-slate-50 px-3 py-2 text-xs ring-1 ring-slate-200 hover:bg-slate-100">
                <x-icon name="paperclip" class="size-4 text-slate-400" />
                <span class="truncate font-medium text-slate-700">{{ $attachment->original_name }}</span>
                <span class="shrink-0 text-slate-400">{{ $attachment->humanSize() }}</span>
            </a>
        </li>
    @endforeach
</ul>
