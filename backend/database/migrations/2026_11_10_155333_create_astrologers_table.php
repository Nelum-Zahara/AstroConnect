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
        Schema::create('astrologers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone', 20)->nullable();
            $table->string('avatar')->nullable();
            $table->enum('gender', ['male', 'female', 'other'])->default('male');
            $table->json('specialties')->nullable();
            $table->json('languages')->nullable();
            $table->unsignedTinyInteger('experience_years')->default(1);
            $table->decimal('per_minute_chat_rate', 8, 2)->default(20.00);
            $table->decimal('per_minute_call_rate', 8, 2)->default(25.00);
            $table->text('bio')->nullable();
            $table->decimal('rating', 3, 2)->default(5.00);
            $table->unsignedInteger('total_reviews')->default(0);
            $table->unsignedInteger('total_consultations')->default(0);
            $table->boolean('is_verified')->default(false);
            $table->enum('status', ['online', 'busy', 'offline'])->default('offline');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('astrologers');
    }
};
