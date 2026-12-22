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
            $table->string('id_card_type', 30)->nullable()->after('is_verified');
            $table->string('id_card_number', 60)->nullable()->after('id_card_type');
            $table->string('id_card_image')->nullable()->after('id_card_number');
            $table->string('verification_method', 30)->nullable()->after('id_card_image');
            $table->timestamp('verified_at')->nullable()->after('verification_method');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('astrologers', function (Blueprint $table) {
            $table->dropColumn([
                'id_card_type',
                'id_card_number',
                'id_card_image',
                'verification_method',
                'verified_at',
            ]);
        });
    }
};
