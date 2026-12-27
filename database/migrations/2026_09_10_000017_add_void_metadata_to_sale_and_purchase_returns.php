<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sale_returns', function (Blueprint $table) {
            $table->string('status', 20)->default('posted')->index()->after('notes');
            $table->timestamp('voided_at')->nullable()->after('status');
            $table->foreignId('voided_by')->nullable()->after('voided_at')->constrained('users')->nullOnDelete();
            $table->text('void_reason')->nullable()->after('voided_by');
        });

        Schema::table('purchase_returns', function (Blueprint $table) {
            $table->string('status', 20)->default('posted')->index()->after('notes');
            $table->timestamp('voided_at')->nullable()->after('status');
            $table->foreignId('voided_by')->nullable()->after('voided_at')->constrained('users')->nullOnDelete();
            $table->text('void_reason')->nullable()->after('voided_by');
        });
    }

    public function down(): void
    {
        Schema::table('sale_returns', function (Blueprint $table) {
            $table->dropForeign(['voided_by']);
            $table->dropIndex(['status']);
            $table->dropColumn(['status', 'voided_at', 'voided_by', 'void_reason']);
        });

        Schema::table('purchase_returns', function (Blueprint $table) {
            $table->dropForeign(['voided_by']);
            $table->dropIndex(['status']);
            $table->dropColumn(['status', 'voided_at', 'voided_by', 'void_reason']);
        });
    }
};
