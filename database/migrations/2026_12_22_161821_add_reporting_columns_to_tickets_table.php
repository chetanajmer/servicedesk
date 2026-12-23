<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->foreignId('resolved_by')->nullable()->after('resolved_at')->constrained('users')->nullOnDelete();
            $table->timestamp('first_response_at')->nullable()->after('assigned_at');
            $table->unsignedSmallInteger('reopen_count')->default(0)->after('closed_at');
            $table->index('resolved_at');
            $table->index('created_at');
        });

        $this->backfill();
    }

    /**
     * Fill the new columns for tickets that existed before this migration.
     */
    private function backfill(): void
    {
        DB::table('tickets')->orderBy('id')->each(function (object $ticket): void {
            $firstResponse = DB::table('ticket_comments')
                ->where('ticket_id', $ticket->id)
                ->where('is_internal', false)
                ->where('user_id', '!=', $ticket->requester_id)
                ->min('created_at');

            $resolver = null;
            if ($ticket->resolved_at !== null) {
                $resolver = DB::table('ticket_activities')
                    ->where('ticket_id', $ticket->id)
                    ->where('action', 'status_changed')
                    ->where('description', 'like', '%to Resolved')
                    ->orderByDesc('id')
                    ->value('user_id') ?? $ticket->assigned_to;
            }

            DB::table('tickets')->where('id', $ticket->id)->update([
                'first_response_at' => $firstResponse,
                'resolved_by' => $resolver,
                'reopen_count' => DB::table('ticket_activities')->where('ticket_id', $ticket->id)->where('action', 'reopened')->count(),
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex(['resolved_at']);
            $table->dropIndex(['created_at']);
            $table->dropConstrainedForeignId('resolved_by');
            $table->dropColumn(['first_response_at', 'reopen_count']);
        });
    }
};
