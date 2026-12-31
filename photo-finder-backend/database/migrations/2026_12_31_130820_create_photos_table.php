<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('photos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('google_drive_connection_id')->nullable();
            $table->uuid('uuid')->unique();
            $table->string('google_drive_file_id')->unique();
            $table->string('name');
            $table->string('mime_type');
            $table->unsignedBigInteger('size')->nullable();
            $table->string('drive_path')->nullable();
            $table->string('thumbnail_url')->nullable();
            $table->string('content_hash', 64)->nullable();
            $table->string('status')->default('pending');
            $table->unsignedInteger('face_count')->default(0);
            $table->timestamp('indexed_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('photos');
    }
};
