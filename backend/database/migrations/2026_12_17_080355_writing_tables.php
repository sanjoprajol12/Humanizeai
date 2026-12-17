<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->timestamps();
            $t->index(['user_id', 'updated_at']);
        });
        Schema::create('document_revisions', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('document_id')->constrained()->cascadeOnDelete();
            $t->integer('version');
            $t->text('original');
            $t->text('output')->nullable();
            $t->string('mode')->nullable();
            $t->string('intensity')->nullable();
            $t->string('model')->nullable();
            $t->integer('tokens')->nullable();
            $t->timestamps();
            $t->unique(['document_id', 'version']);
        });
        Schema::create('ai_feedback', function (Blueprint $t) {
            $t->foreignUuid('revision_id')->primary()->constrained('document_revisions')->cascadeOnDelete();
            $t->boolean('helpful');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['ai_feedback', 'document_revisions', 'documents'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
