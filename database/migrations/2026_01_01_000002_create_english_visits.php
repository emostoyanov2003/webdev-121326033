<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('english_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('english_children')->restrictOnDelete();
            $table->date('date');
            $table->boolean('present')->default(true);
            $table->enum('visit_type', ['standard','double'])->default('standard');
            $table->unsignedTinyInteger('visit_units')->default(1);
            $table->foreignId('teacher_id')->constrained('english_users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['child_id','date'], 'english_visit_child_date');
            $table->index(['date','present'], 'english_visits_date_present');
        });
        Schema::create('english_visit_deletion_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visit_id')->nullable()->constrained('english_visits')->nullOnDelete();
            $table->string('pending_key', 64)->nullable()->unique();
            $table->foreignId('child_id')->constrained('english_children')->restrictOnDelete();
            $table->string('child_name', 150);
            $table->string('child_surname', 150);
            $table->string('child_last_name', 150);
            $table->string('kindergarten');
            $table->string('group');
            $table->date('visit_date');
            $table->string('visit_type', 16);
            $table->unsignedTinyInteger('visit_units');
            $table->foreignId('teacher_id')->constrained('english_users')->restrictOnDelete();
            $table->string('academic_year', 9);
            $table->text('reason')->nullable();
            $table->enum('status', ['pending','approved','rejected'])->default('pending');
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('english_users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
            $table->index(['academic_year','status'], 'english_delete_year_status');
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('english_visit_deletion_requests');
        Schema::dropIfExists('english_visits');
    }
};
