<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Counseling booking + SIMULATED payments + revenue-sharing records.
 *
 * - Existing `services` (Layanan) are extended to be bookable — no second
 *   services table. Existing membership tables are reused.
 * - `transactions` hold every purchase (membership or counseling). In this
 *   phase every row is a simulation (is_simulated = true, gateway "simulated").
 * - `doctor_earnings` are accounting snapshots only; no payouts exist.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('membership_plans', function (Blueprint $table) {
            $table->boolean('price_includes_tax')->default(true)->after('price');
            $table->decimal('tax_rate', 5, 2)->default(11)->after('price_includes_tax'); // PPN %
        });

        Schema::table('services', function (Blueprint $table) {
            $table->boolean('is_bookable')->default(false)->after('is_published');
            $table->decimal('price_per_session', 12, 2)->nullable()->after('is_bookable');
            $table->unsignedSmallInteger('session_duration_minutes')->default(60)->after('price_per_session');
            $table->unsignedTinyInteger('max_sessions')->default(4)->after('session_duration_minutes');
        });

        // Psychologists (users) who may be booked for a service. No rows = every verified psychologist.
        Schema::create('doctor_service', function (Blueprint $table) {
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['service_id', 'user_id']);
        });

        Schema::table('site_settings', function (Blueprint $table) {
            $table->string('consultation_contact_method', 20)->default('whatsapp');
            $table->decimal('default_session_price', 12, 2)->default(225000);
            $table->decimal('default_membership_price', 12, 2)->default(367000);
            $table->decimal('default_membership_tax_rate', 5, 2)->default(11);
            $table->unsignedSmallInteger('default_membership_duration_days')->default(30);
            $table->unsignedSmallInteger('booking_payment_window_minutes')->default(30);
        });

        Schema::create('counseling_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 30)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();           // patient
            $table->foreignId('doctor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('sessions')->default(1);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('subtotal', 12, 2);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->json('pricing_snapshot');   // service, doctor, discount rule at booking time
            $table->timestamp('scheduled_at')->nullable();
            $table->unsignedSmallInteger('duration_minutes')->default(60);
            $table->string('status', 20)->default('pending_payment');
            $table->timestamp('payment_due_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason', 500)->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('meeting_platform', 20)->nullable(); // zoom | google_meet | other
            $table->string('meeting_url', 500)->nullable();
            $table->text('meeting_instructions')->nullable();
            $table->string('patient_notes', 500)->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
            $table->index(['doctor_id', 'scheduled_at', 'status']);
            $table->index(['status', 'payment_due_at']);
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 30)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // patient
            $table->string('type', 20); // membership | counseling
            $table->foreignId('membership_plan_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('counseling_booking_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description', 255);
            $table->json('item_snapshot');
            $table->decimal('subtotal', 12, 2);              // before discount
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->boolean('tax_included')->default(true);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('total', 12, 2);                 // amount the patient "pays"
            $table->string('currency', 3)->default('IDR');
            $table->string('payment_method', 40)->default('simulated');
            $table->string('gateway', 40)->default('simulated');
            $table->string('gateway_reference', 100)->nullable();
            $table->boolean('is_simulated')->default(true);
            $table->string('status', 20)->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
            $table->index(['type', 'status', 'paid_at']);
        });

        Schema::create('revenue_sharing_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->foreignId('doctor_id')->nullable()->constrained('users')->cascadeOnDelete(); // null = any doctor
            $table->foreignId('service_id')->nullable()->constrained()->cascadeOnDelete();       // null = any service
            $table->decimal('doctor_percentage', 5, 2);
            $table->decimal('platform_percentage', 5, 2);
            $table->boolean('is_active')->default(true);
            $table->string('notes', 500)->nullable();
            $table->timestamps();
            $table->index(['is_active', 'doctor_id', 'service_id']);
        });

        Schema::create('doctor_earnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('counseling_booking_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('revenue_sharing_rule_id')->nullable()->constrained()->nullOnDelete();
            $table->json('rule_snapshot')->nullable();
            $table->decimal('gross_amount', 12, 2);
            $table->decimal('doctor_percentage', 5, 2);
            $table->decimal('platform_percentage', 5, 2);
            $table->decimal('doctor_share', 12, 2);
            $table->decimal('platform_share', 12, 2);
            $table->string('status', 20)->default('recorded'); // recorded | reversed (no payouts yet)
            $table->boolean('is_simulated')->default(true);
            $table->timestamp('calculated_at');
            $table->timestamps();
            $table->index(['doctor_id', 'calculated_at']);
        });

        Schema::create('financial_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->nullableMorphs('subject');
            $table->string('action', 40);
            $table->string('description', 500);
            $table->json('previous_values')->nullable();
            $table->json('new_values')->nullable();
            $table->timestamps();
            $table->index(['action', 'created_at']);
        });

        // SiteSetting::current() caches the row forever; drop it so the new columns are read.
        Cache::forget('site_settings');
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_activity_logs');
        Schema::dropIfExists('doctor_earnings');
        Schema::dropIfExists('revenue_sharing_rules');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('counseling_bookings');
        Schema::table('site_settings', fn (Blueprint $table) => $table->dropColumn([
            'consultation_contact_method', 'default_session_price', 'default_membership_price',
            'default_membership_tax_rate', 'default_membership_duration_days', 'booking_payment_window_minutes',
        ]));
        Schema::dropIfExists('doctor_service');
        Schema::table('services', fn (Blueprint $table) => $table->dropColumn(['is_bookable', 'price_per_session', 'session_duration_minutes', 'max_sessions']));
        Schema::table('membership_plans', fn (Blueprint $table) => $table->dropColumn(['price_includes_tax', 'tax_rate']));
    }
};
