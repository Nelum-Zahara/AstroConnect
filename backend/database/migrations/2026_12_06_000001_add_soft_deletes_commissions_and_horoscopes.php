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
        Schema::table('astrologers', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('consultations', function (Blueprint $table) {
            $table->unsignedInteger('free_minutes_applied')->default(0)->after('duration_minutes');
            $table->decimal('platform_commission', 10, 2)->default(0.00)->after('total_amount');
            $table->decimal('astrologer_earning', 10, 2)->default(0.00)->after('platform_commission');
        });

        Schema::create('horoscopes', function (Blueprint $table) {
            $table->id();
            $table->string('sign', 20);
            $table->date('date');
            $table->string('date_range', 40);
            $table->string('element', 20);
            $table->string('lucky_color', 40);
            $table->unsignedInteger('lucky_number');
            $table->string('mood', 40);
            $table->text('prediction');
            $table->timestamps();

            $table->unique(['sign', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('horoscopes');

        Schema::table('consultations', function (Blueprint $table) {
            $table->dropColumn(['free_minutes_applied', 'platform_commission', 'astrologer_earning']);
        });

        Schema::table('astrologers', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
