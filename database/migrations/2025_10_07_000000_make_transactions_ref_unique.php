<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void {
        // Check for existing duplicate (userid, ref) pairs
        $duplicates = DB::table('transactions')
            ->select('userid', 'ref', DB::raw('COUNT(*) as cnt'))
            ->groupBy('userid', 'ref')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        if ($duplicates->isNotEmpty()) {
            $autoFix = env('AUTO_FIX_TRANSACTION_REF', false);
            if (!$autoFix) {
                $groups = $duplicates->map(function($d){ return "userid={$d->userid}, ref={$d->ref}, count={$d->cnt}"; })->toArray();
                $message = "Found duplicate (userid, ref) values in transactions table:\n" . implode("\n", $groups) . "\nSet AUTO_FIX_TRANSACTION_REF=true in your environment to auto-rename duplicates before running this migration.";
                throw new \RuntimeException($message);
            }

            // Auto-fix duplicates by appending -dup-<id> to ref for all but the first row
            foreach ($duplicates as $dup) {
                $rows = DB::table('transactions')
                    ->where('userid', $dup->userid)
                    ->where('ref', $dup->ref)
                    ->orderBy('id')
                    ->get();

                $first = true;
                foreach ($rows as $row) {
                    if ($first) { $first = false; continue; }
                    $newRef = $row->ref . '-dup-' . $row->id;
                    DB::table('transactions')->where('id', $row->id)->update(['ref' => $newRef]);
                }
            }
        }

        // Add unique index on userid+ref
        Schema::table('transactions', function (Blueprint $table) {
            $table->unique(['userid', 'ref'], 'transactions_userid_ref_unique');
        });
    }

    public function down(): void {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropUnique('transactions_userid_ref_unique');
        });
    }
};
