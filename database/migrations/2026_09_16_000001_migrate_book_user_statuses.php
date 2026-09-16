<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('book_user')->orderBy('user_id')->orderBy('book_id')->each(function (object $row): void {
            $status = match ($row->status) {
                'owned' => $row->finished_at ? 'finished' : ($row->started_at ? 'paused' : 'want_to_read'),
                'wishlist' => 'want_to_read',
                default => $row->status,
            };

            if ($status !== $row->status) {
                DB::table('book_user')->where('user_id', $row->user_id)->where('book_id', $row->book_id)->update(['status' => $status]);
            }
        });
    }

    public function down(): void
    {
        DB::table('book_user')->where('status', 'want_to_read')->update(['status' => 'wishlist']);
        DB::table('book_user')->where('status', 'finished')->update(['status' => 'owned']);
        DB::table('book_user')->whereIn('status', ['paused', 'dnf'])->update(['status' => 'owned']);
    }
};
