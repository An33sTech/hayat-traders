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
        Schema::table('company_incentive_credits', function (Blueprint $table) {
            $table->enum('status', ['pending', 'posted', 'voided'])->default('pending')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('company_incentive_credits', function (Blueprint $table) {
            $table->enum('status', ['posted', 'voided'])->default('posted')->change();
        });
    }
};
