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
        Schema::create('face_embeddings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('photo_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('face_index')->default(0);
            $table->decimal('confidence', 5, 4)->nullable();
            $table->json('bbox')->nullable();
            $table->string('model', 64)->default('buffalo_l');
            $table->timestamps();
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS vector');
            DB::statement('ALTER TABLE face_embeddings ADD COLUMN embedding vector(512)');
            DB::statement('CREATE INDEX face_embeddings_embedding_idx ON face_embeddings USING hnsw (embedding vector_cosine_ops)');
        } else {
            Schema::table('face_embeddings', function (Blueprint $table) {
                $table->json('embedding')->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('face_embeddings');
    }
};
