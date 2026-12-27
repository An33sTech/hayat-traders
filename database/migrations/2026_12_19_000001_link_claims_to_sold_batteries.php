<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('claims', function (Blueprint $table) {
            $table->foreignId('sale_item_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('invoice_unit_code', 100)->nullable();
            $table->string('identification_note', 500)->nullable();
            $table->string('replacement_serial', 100)->nullable()->index();
            $table->string('company_credit_reference', 100)->nullable();
            $table->string('fresh_serial', 100)->nullable();
            $table->date('defective_return_date')->nullable();
            $table->index(['status', 'rejected_disposition']);
        });
    }

    public function down(): void
    {
        Schema::table('claims', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sale_item_id');
            $table->dropIndex(['status', 'rejected_disposition']);
            $table->dropIndex(['replacement_serial']);
            $table->dropColumn(['invoice_unit_code', 'identification_note', 'replacement_serial', 'company_credit_reference', 'fresh_serial', 'defective_return_date']);
        });
    }
};
