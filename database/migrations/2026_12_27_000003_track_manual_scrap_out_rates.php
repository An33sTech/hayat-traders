<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scrap_transactions', function (Blueprint $table) {
            // Older adjustment-outs have zero amounts but used average cost.
            $table->boolean('manual_out_rate')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('scrap_transactions', fn (Blueprint $table) => $table->dropColumn('manual_out_rate'));
    }
};
