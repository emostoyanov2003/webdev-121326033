<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('english_kindergartens', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });
        Schema::create('english_kindergarten_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kindergarten_id')->constrained('english_kindergartens')->cascadeOnDelete();
            $table->string('name');
            $table->decimal('tax', 10, 2)->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['kindergarten_id', 'name'], 'english_kg_group_unique');
        });
        Schema::create('english_kindergarten_teacher', function (Blueprint $table) {
            $table->foreignId('kindergarten_id')->constrained('english_kindergartens')->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('english_users')->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['kindergarten_id', 'teacher_id'], 'english_kg_teacher_pk');
        });
        Schema::create('english_children', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('english_users')->restrictOnDelete();
            $table->foreignId('kindergarten_id')->constrained('english_kindergartens')->restrictOnDelete();
            $table->foreignId('kindergarten_group_id')->constrained('english_kindergarten_groups')->restrictOnDelete();
            $table->string('name', 150);
            $table->string('surname', 150);
            $table->string('last_name', 150);
            // Display labels retained to support the original Blade filters.
            // Foreign keys are authoritative; labels are synchronized on changes.
            $table->string('kindergarten');
            $table->string('group');
            $table->string('academic_year', 9);
            $table->string('parent_name', 150);
            $table->string('parent_surname', 150);
            $table->string('parent_last_name', 150);
            $table->string('phone', 30);
            $table->string('email');
            $table->decimal('money_to_pay', 12, 2)->default(0);
            $table->unsignedTinyInteger('discount')->default(0);
            $table->boolean('status')->default(false); // 0 = enrolled, 1 = unenrolled
            $table->timestamps();
            $table->unique(['user_id','academic_year','name','surname','last_name'], 'english_unique_child_year');
            $table->index(['academic_year','kindergarten_id','kindergarten_group_id'], 'english_children_cohort');
        });
        Schema::create('english_enrollment_requests', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('surname', 150);
            $table->string('last_name', 150);
            $table->string('requested_kindergarten');
            $table->string('group');
            $table->string('academic_year', 9);
            $table->string('parent_name', 150);
            $table->string('parent_surname', 150);
            $table->string('parent_last_name', 150);
            $table->string('phone', 30);
            $table->string('email');
            $table->foreignId('user_id')->constrained('english_users')->restrictOnDelete();
            $table->enum('status', ['pending','approved','rejected'])->default('pending');
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('english_users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('child_id')->nullable()->constrained('english_children')->nullOnDelete();
            $table->timestamps();
            $table->index(['academic_year','status'], 'english_enrollment_year_status');
        });
    }
    public function down(): void
    {
        foreach (['english_enrollment_requests','english_children','english_kindergarten_teacher','english_kindergarten_groups','english_kindergartens'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
