<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Patient membership (Free / Premium) — NO payment tables.
 *
 * Free is the default for every patient and needs no row. Premium exists
 * only as a subscription granted by an administrator (directly or by
 * approving a request). Prices are plan information / snapshots, never
 * payment records. History is append-only: nothing is overwritten.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2)->nullable(); // display only; null = "hubungi admin"
            $table->unsignedSmallInteger('duration_days');
            $table->string('membership_level', 20)->default('premium');
            $table->string('promo_text', 200)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('membership_benefits', function (Blueprint $table) {
            $table->id();
            // null = applies to every Premium plan
            $table->foreignId('membership_plan_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name', 160);
            $table->text('description')->nullable();
            $table->string('benefit_type', 40);
            $table->string('discount_type', 20)->nullable(); // percentage | fixed
            $table->decimal('benefit_value', 12, 2)->nullable();
            $table->decimal('max_discount', 12, 2)->nullable();
            $table->decimal('min_purchase', 12, 2)->nullable();
            $table->json('configuration')->nullable(); // e.g. {"service_ids":[1,2]}
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['benefit_type', 'is_active']);
        });

        Schema::create('membership_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('membership_plan_id')->nullable()->constrained()->nullOnDelete();
            $table->json('plan_snapshot');
            $table->string('status', 20)->default('pending');
            $table->timestamp('requested_at');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status']);
            $table->index(['status', 'requested_at']);
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('membership_plan_id')->nullable()->constrained()->nullOnDelete();
            // One subscription per approved request at most (blocks double approval).
            $table->foreignId('membership_request_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('active');
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->decimal('amount', 12, 2)->nullable(); // plan price snapshot — NOT a payment
            $table->json('plan_snapshot');
            $table->string('activation_type', 30);
            $table->foreignId('activated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('activation_reason')->nullable();
            $table->text('notes')->nullable();
            $table->json('reminders_sent')->nullable();
            $table->timestamp('expired_notified_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status', 'ends_at']);
            $table->index(['status', 'ends_at']);
        });

        Schema::create('membership_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // the patient
            $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('membership_request_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 40);
            $table->string('description', 500);
            $table->json('previous_values')->nullable();
            $table->json('new_values')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });

        // Standard Laravel table for in-app (database) notifications.
        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }

        // "Exclusive educational materials": articles readable by Premium members only.
        Schema::table('articles', function (Blueprint $table) {
            $table->boolean('is_premium')->default(false)->after('is_featured');
        });
    }

    public function down(): void
    {
        Schema::table('articles', fn (Blueprint $table) => $table->dropColumn('is_premium'));
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('membership_activity_logs');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('membership_requests');
        Schema::dropIfExists('membership_benefits');
        Schema::dropIfExists('membership_plans');
    }
};
