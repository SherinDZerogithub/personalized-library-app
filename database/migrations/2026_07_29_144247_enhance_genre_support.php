<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Create genres table with all major book genres
        Schema::create('genres', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->string('icon')->nullable(); // Emoji or icon for each genre
            $table->string('color')->nullable(); // Color accent for UI
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // Create pivot table for book-genre many-to-many relationship
        Schema::create('book_genre', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('genre_id')->constrained()->cascadeOnDelete();
            $table->boolean('primary')->default(false); // Mark one genre as primary
            $table->timestamps();
            $table->unique(['book_id', 'genre_id']);
            $table->index(['book_id', 'primary']);
        });

        // Add mood and theme columns for enhanced recommendations
        Schema::table('books', function (Blueprint $table) {
            $table->string('mood')->nullable(); // e.g., 'thoughtful', 'exciting', 'cozy'
            $table->json('themes')->nullable(); // Array of themes like 'coming-of-age', 'revenge', etc.
        });

        // Add reading history tracking for smarter recommendations
        Schema::table('book_user', function (Blueprint $table) {
            $table->timestamp('last_accessed_at')->nullable();
            $table->unsignedTinyInteger('completion_percentage')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_genre');
        Schema::dropIfExists('genres');
        
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn(['mood', 'themes']);
        });

        Schema::table('book_user', function (Blueprint $table) {
            $table->dropColumn(['last_accessed_at', 'completion_percentage']);
        });
    }
};