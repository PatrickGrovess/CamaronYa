<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id(); $table->string('name', 100); $table->string('slug', 120)->unique(); $table->text('description')->nullable();
            $table->string('icon', 50)->default('briefcase'); $table->boolean('is_active')->default(true)->index(); $table->timestamps();
        });
        Schema::create('worker_profiles', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete(); $table->text('biography')->nullable();
            $table->unsignedSmallInteger('experience_years')->default(0); $table->string('province', 80)->nullable(); $table->string('location', 120)->nullable();
            $table->decimal('hourly_rate', 10, 2)->nullable(); $table->boolean('is_verified')->default(false); $table->boolean('availability')->default(true); $table->timestamps();
            $table->index(['province', 'availability']);
        });
        Schema::create('job_offers', function (Blueprint $table) {
            $table->id(); $table->foreignId('client_id')->constrained('users')->restrictOnDelete(); $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('title', 150); $table->text('description'); $table->string('province', 80); $table->string('location', 120);
            $table->decimal('budget', 10, 2); $table->date('scheduled_date'); $table->text('requirements')->nullable();
            $table->string('status', 30)->default('open')->index(); $table->timestamps(); $table->index(['category_id', 'province', 'status']);
        });
        Schema::create('applications', function (Blueprint $table) {
            $table->id(); $table->foreignId('job_offer_id')->constrained('job_offers')->cascadeOnDelete(); $table->foreignId('worker_id')->constrained('users')->restrictOnDelete();
            $table->text('message'); $table->string('status', 20)->default('pending')->index(); $table->timestamps();
            $table->unique(['job_offer_id', 'worker_id']);
        });
        Schema::create('contracts', function (Blueprint $table) {
            $table->id(); $table->foreignId('job_offer_id')->unique()->constrained('job_offers')->restrictOnDelete();
            $table->foreignId('application_id')->unique()->constrained('applications')->restrictOnDelete();
            $table->foreignId('client_id')->constrained('users')->restrictOnDelete(); $table->foreignId('worker_id')->constrained('users')->restrictOnDelete();
            $table->decimal('agreed_amount', 10, 2); $table->string('status', 30)->default('assigned')->index(); $table->timestamp('completed_at')->nullable(); $table->timestamps();
        });
        Schema::create('reviews', function (Blueprint $table) {
            $table->id(); $table->foreignId('contract_id')->constrained()->cascadeOnDelete(); $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_user_id')->constrained('users')->restrictOnDelete(); $table->unsignedTinyInteger('rating'); $table->text('comment')->nullable(); $table->timestamps();
            $table->unique(['contract_id', 'reviewer_id']); $table->index(['reviewed_user_id', 'rating']);
        });
        Schema::create('payments', function (Blueprint $table) {
            $table->id(); $table->foreignId('contract_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('amount', 10, 2); $table->decimal('client_fee', 10, 2); $table->decimal('worker_fee', 10, 2);
            $table->decimal('platform_commission', 10, 2); $table->decimal('worker_amount', 10, 2); $table->string('status', 20)->default('simulated');
            $table->string('mode', 20)->default('demo'); $table->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('payments'); Schema::dropIfExists('reviews'); Schema::dropIfExists('contracts');
        Schema::dropIfExists('applications'); Schema::dropIfExists('job_offers'); Schema::dropIfExists('worker_profiles'); Schema::dropIfExists('categories');
    }
};
