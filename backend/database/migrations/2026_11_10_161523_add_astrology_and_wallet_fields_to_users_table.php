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
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->after('email');
            $table->enum('gender', ['male', 'female', 'other'])->default('male')->after('is_active');
            $table->date('date_of_birth')->nullable()->after('gender');
            $table->time('time_of_birth')->nullable()->after('date_of_birth');
            $table->string('place_of_birth')->nullable()->after('time_of_birth');
            $table->decimal('wallet_balance', 10, 2)->default(0.00)->after('place_of_birth');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'phone',
                'gender',
                'date_of_birth',
                'time_of_birth',
                'place_of_birth',
                'wallet_balance',
            ]);
        });
    }
};
