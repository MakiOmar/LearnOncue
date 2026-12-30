<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('level_id')->nullable()->after('educational_stage_id')->constrained('levels')->nullOnDelete();
            $table->string('level_confirmed_year', 20)->nullable()->after('level_id');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->string('pricing_type', 20)->default('free')->change();
            $table->string('checkout_methods', 20)->default('manual')->after('pricing_type');
            $table->index(['status', 'educational_stage_id', 'level_id'], 'courses_status_stage_level_index');
        });

        DB::table('courses')->where('pricing_type', 'subscription')->update(['pricing_type' => 'paid']);

        Schema::table('course_enrollments', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'course_id']);
            $table->string('academic_year', 20)->nullable()->after('course_id');
            $table->foreignId('level_id')->nullable()->after('academic_year')->constrained('levels')->nullOnDelete();
            $table->index(['user_id', 'course_id', 'academic_year', 'status'], 'enrollments_user_course_year_status_index');
        });

        $year = '2026/2027';
        foreach (DB::table('course_enrollments')->whereNull('academic_year')->orderBy('id')->get() as $row) {
            $course = DB::table('courses')->where('id', $row->course_id)->first();
            DB::table('course_enrollments')->where('id', $row->id)->update([
                'academic_year' => $year,
                'level_id' => $course->level_id ?? null,
            ]);
        }

        Schema::table('course_enrollments', function (Blueprint $table) {
            $table->unique(['user_id', 'course_id', 'academic_year'], 'enrollments_user_course_year_unique');
        });

        Schema::table('course_purchases', function (Blueprint $table) {
            $table->string('payment_method', 40)->nullable()->change();
            $table->string('payment_status', 40)->default('pending')->change();
            $table->string('purchase_type', 20)->default('course')->change();
            $table->string('currency', 3)->default('EGP')->change();
            $table->string('academic_year', 20)->nullable()->after('currency');
            $table->foreignId('instructor_id')->nullable()->after('academic_year')->constrained('users')->nullOnDelete();
            $table->string('open_slot', 10)->nullable()->after('instructor_id');
        });

        DB::table('course_purchases')->where('currency', 'USD')->orWhereNull('currency')->update(['currency' => 'EGP']);

        Schema::table('course_purchases', function (Blueprint $table) {
            $table->unique(['user_id', 'course_id', 'academic_year', 'open_slot'], 'purchases_open_slot_unique');
        });

        Schema::table('payment_requests', function (Blueprint $table) {
            $table->string('academic_year', 20)->nullable()->after('course_id');
            $table->foreignId('course_purchase_id')->nullable()->after('academic_year')->constrained('course_purchases')->nullOnDelete();
            $table->string('open_slot', 10)->nullable()->after('course_purchase_id');
            $table->index(['course_id', 'academic_year', 'status']);
        });

        DB::table('payment_requests')->whereNull('academic_year')->update(['academic_year' => $year]);
        DB::table('course_purchases')->whereNull('academic_year')->update(['academic_year' => $year]);

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('course_purchase_id')->nullable()->constrained('course_purchases')->nullOnDelete();
            $table->string('academic_year', 20);
            $table->string('gateway', 40)->default('fawry');
            $table->string('merchant_ref_num')->unique();
            $table->string('gateway_reference')->nullable();
            $table->string('gateway_payment_reference')->nullable();
            $table->string('gateway_order_status', 40)->nullable();
            $table->decimal('amount', 10, 2);
            $table->decimal('gateway_fees', 10, 2)->nullable();
            $table->string('currency', 3)->default('EGP');
            $table->string('status', 40)->default('pending');
            $table->string('open_slot', 10)->nullable();
            $table->json('gateway_meta')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('last_status_checked_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'course_id', 'academic_year', 'open_slot'], 'payments_open_slot_unique');
            $table->index(['status', 'expires_at']);
            $table->index(['course_id', 'status']);
        });

        Schema::create('academic_year_rollovers', function (Blueprint $table) {
            $table->id();
            $table->string('from_year', 20);
            $table->string('to_year', 20)->unique();
            $table->string('status', 20)->default('pending');
            $table->unsignedInteger('enrollments_deactivated')->default(0);
            $table->unsignedInteger('payments_expired')->default(0);
            $table->unsignedInteger('requests_expired')->default(0);
            $table->text('error')->nullable();
            $table->timestamps();
        });

        Schema::create('playback_locks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('playback_session_id', 64);
            $table->foreignId('lesson_id')->nullable()->constrained('lessons')->nullOnDelete();
            $table->timestamp('heartbeat_at');
            $table->timestamps();
        });

        if (! DB::table('site_settings')->where('key', 'current_academic_year')->exists()) {
            DB::table('site_settings')->insert([
                'key' => 'current_academic_year',
                'value' => '2026/2027',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('playback_locks');
        Schema::dropIfExists('academic_year_rollovers');
        Schema::dropIfExists('payments');

        Schema::table('payment_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('course_purchase_id');
            $table->dropColumn(['academic_year', 'open_slot']);
        });

        Schema::table('course_purchases', function (Blueprint $table) {
            $table->dropUnique('purchases_open_slot_unique');
            $table->dropConstrainedForeignId('instructor_id');
            $table->dropColumn(['academic_year', 'open_slot']);
        });

        Schema::table('course_enrollments', function (Blueprint $table) {
            $table->dropUnique('enrollments_user_course_year_unique');
            $table->dropIndex('enrollments_user_course_year_status_index');
            $table->dropConstrainedForeignId('level_id');
            $table->dropColumn('academic_year');
            $table->unique(['user_id', 'course_id']);
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropIndex('courses_status_stage_level_index');
            $table->dropColumn('checkout_methods');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('level_id');
            $table->dropColumn('level_confirmed_year');
        });
    }
};
