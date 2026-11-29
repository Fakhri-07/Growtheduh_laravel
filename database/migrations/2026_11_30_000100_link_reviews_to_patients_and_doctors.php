<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reviews (testimonials) now belong to the patient who wrote them and the
 * psychologist they are about. Both columns are nullable so older anonymous
 * reviews are kept unchanged; deleting an account keeps its reviews.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('testimonials', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            $table->foreignId('doctor_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            $table->index(['user_id', 'created_at']);
            $table->index(['doctor_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('testimonials', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['doctor_id']);
            $table->dropIndex(['user_id', 'created_at']);
            $table->dropIndex(['doctor_id', 'status']);
            $table->dropColumn(['user_id', 'doctor_id']);
        });
    }
};
