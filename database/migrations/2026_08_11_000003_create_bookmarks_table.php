<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookmarks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('folder_id')->nullable()->constrained()->nullOnDelete();
            $table->string('url');
            $table->string('title');
            $table->text('description')->nullable();
            $table->boolean('is_favorite')->default(false);
            $table->boolean('is_read_later')->default(false);
            $table->timestamps();
            $table->index('user_id');
            $table->index('folder_id');
            $table->index('is_favorite');
            $table->index('is_read_later');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookmarks');
    }
};
