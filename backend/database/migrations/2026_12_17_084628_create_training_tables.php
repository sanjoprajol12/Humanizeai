<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_samples', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('source');
            $t->text('original');
            $t->text('preferred');
            $t->text('reference');
            $t->string('status')->default('pending');
            $t->string('split')->nullable();
            $t->string('generator')->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'status']);
        });
        Schema::create('training_runs', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('action');
            $t->string('status');
            $t->string('message');
            $t->boolean('active')->default(false);
            $t->json('metrics')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_runs');
        Schema::dropIfExists('training_samples');
    }
};
