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
        Schema::create('live_lessons', function (Blueprint $table) {
            $table->id();
            
            // Relations
            $table->foreignId('lesson_id')->constrained()->onDelete('cascade');
            $table->foreignId('instructor_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('course_id')->constrained()->onDelete('cascade');
            
            // Basic Info
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('topic')->nullable();
            
            // Scheduling
            $table->dateTime('scheduled_start_time');
            $table->dateTime('scheduled_end_time');
            $table->dateTime('actual_start_time')->nullable();
            $table->dateTime('actual_end_time')->nullable();
            $table->integer('duration_minutes')->default(60);
            $table->string('timezone')->default('Africa/Cairo');
            
            // Meeting Platform Details
            $table->enum('meeting_platform', ['zoom', 'google_meet', 'microsoft_teams', 'jitsi', 'webrtc', 'custom'])
                  ->default('jitsi');
            $table->string('meeting_url')->nullable();
            $table->string('meeting_id')->nullable();
            $table->string('meeting_password')->nullable();
            $table->string('room_id')->nullable();
            
            // Status & Capacity
            $table->enum('status', ['scheduled', 'live', 'completed', 'cancelled', 'rescheduled'])
                  ->default('scheduled');
            $table->integer('max_participants')->default(100);
            $table->integer('current_participants')->default(0);
            
            // Recurring Settings
            $table->boolean('is_recurring')->default(false);
            $table->enum('recurrence_pattern', ['daily', 'weekly', 'biweekly', 'monthly', 'custom'])
                  ->nullable();
            $table->dateTime('recurrence_end_date')->nullable();
            $table->json('recurrence_settings')->nullable();
            
            // Recording
            $table->boolean('is_recorded')->default(false);
            $table->boolean('auto_record')->default(false);
            $table->string('recording_url')->nullable();
            $table->integer('recording_duration')->nullable(); // in seconds
            $table->decimal('recording_size_mb', 10, 2)->nullable();
            $table->dateTime('recording_available_until')->nullable();
            
            // Interaction Settings
            $table->boolean('allow_chat')->default(true);
            $table->boolean('allow_questions')->default(true);
            $table->boolean('allow_polls')->default(true);
            $table->boolean('enable_waiting_room')->default(false);
            $table->boolean('enable_screen_share')->default(true);
            $table->boolean('enable_whiteboard')->default(true);
            $table->boolean('mute_participants_on_entry')->default(false);
            
            // Notifications
            $table->timestamp('reminder_sent_at')->nullable();
            $table->integer('notification_minutes_before')->default(15);
            $table->json('notification_settings')->nullable();
            
            // Attendance
            $table->integer('total_attended')->default(0);
            $table->integer('total_registered')->default(0);
            $table->decimal('attendance_rate', 5, 2)->nullable();
            
            // Additional Info
            $table->text('instructor_notes')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->json('metadata')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes
            $table->index('scheduled_start_time');
            $table->index('status');
            $table->index(['course_id', 'scheduled_start_time']);
            $table->index(['instructor_id', 'scheduled_start_time']);
        });
        
        // Live Lesson Participants (Attendance tracking)
        Schema::create('live_lesson_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('live_lesson_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            
            $table->enum('registration_status', ['registered', 'cancelled', 'waitlisted'])
                  ->default('registered');
            $table->timestamp('registered_at')->useCurrent();
            
            // Attendance
            $table->boolean('attended')->default(false);
            $table->dateTime('joined_at')->nullable();
            $table->dateTime('left_at')->nullable();
            $table->integer('duration_minutes')->nullable();
            $table->integer('engagement_score')->nullable(); // 0-100
            
            // Interaction
            $table->integer('questions_asked')->default(0);
            $table->integer('chat_messages')->default(0);
            $table->integer('polls_answered')->default(0);
            $table->boolean('raised_hand')->default(false);
            
            // Device & Connection
            $table->string('device_type')->nullable(); // mobile, tablet, desktop
            $table->string('browser')->nullable();
            $table->string('ip_address')->nullable();
            $table->enum('connection_quality', ['excellent', 'good', 'fair', 'poor'])->nullable();
            
            $table->timestamps();
            
            $table->unique(['live_lesson_id', 'user_id']);
            $table->index(['user_id', 'attended']);
        });
        
        // Live Lesson Resources (Materials shared during session)
        Schema::create('live_lesson_resources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('live_lesson_id')->constrained()->onDelete('cascade');
            
            $table->string('title');
            $table->enum('type', ['document', 'presentation', 'video', 'link', 'whiteboard', 'code', 'other']);
            $table->string('file_path')->nullable();
            $table->string('url')->nullable();
            $table->bigInteger('file_size')->nullable(); // in bytes
            $table->text('description')->nullable();
            $table->integer('display_order')->default(0);
            $table->boolean('is_downloadable')->default(true);
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('live_lesson_resources');
        Schema::dropIfExists('live_lesson_participants');
        Schema::dropIfExists('live_lessons');
    }
};

