<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->backfillPaymentRequests();
        $this->backfillUniqueOpenSlots('payments', 'status', 'pending');
        $this->backfillUniqueOpenSlots('course_purchases', 'payment_status', 'pending');
    }

    public function down(): void
    {
        throw new RuntimeException('Pending open_slot backfill is irreversible. Restore the database from backup.');
    }

    private function backfillPaymentRequests(): void
    {
        if (! Schema::hasTable('payment_requests') || ! Schema::hasColumn('payment_requests', 'open_slot')) {
            return;
        }

        DB::table('payment_requests')
            ->where('status', 'pending')
            ->whereNull('open_slot')
            ->orderBy('id')
            ->chunkById(100, function ($rows): void {
                DB::table('payment_requests')
                    ->whereIn('id', $rows->pluck('id'))
                    ->whereNull('open_slot')
                    ->update(['open_slot' => 'open']);
            });
    }

    private function backfillUniqueOpenSlots(string $table, string $statusColumn, string $pendingStatus): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'open_slot')) {
            return;
        }

        $lastId = null;

        do {
            $query = DB::table($table)
                ->where($statusColumn, $pendingStatus)
                ->whereNull('open_slot')
                ->orderByDesc('id')
                ->limit(100);

            if ($lastId !== null) {
                $query->where('id', '<', $lastId);
            }

            $rows = $query->get();

            foreach ($rows as $row) {
                $taken = DB::table($table)
                    ->where('user_id', $row->user_id)
                    ->where('course_id', $row->course_id)
                    ->where('academic_year', $row->academic_year)
                    ->where('open_slot', 'open')
                    ->exists();

                if (! $taken) {
                    DB::table($table)
                        ->where('id', $row->id)
                        ->whereNull('open_slot')
                        ->update(['open_slot' => 'open']);
                }

                $lastId = $row->id;
            }
        } while ($rows->count() === 100);
    }
};
