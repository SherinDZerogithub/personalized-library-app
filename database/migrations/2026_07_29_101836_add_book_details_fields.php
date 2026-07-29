<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->unsignedInteger('page_count')->nullable();
        });

        Schema::table('book_user', function (Blueprint $table) {
            $table->unsignedInteger('current_page')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn('page_count');
        });
        Schema::table('book_user', function (Blueprint $table) {
            $table->dropColumn(['current_page', 'started_at', 'finished_at']);
        });
    }
};
