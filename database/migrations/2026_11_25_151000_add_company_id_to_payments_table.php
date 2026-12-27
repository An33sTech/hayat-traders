<?php

use App\Models\Payment;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            if (! Schema::hasColumn('payments', 'company_id')) {
                $table->foreignId('company_id')->nullable()->after('supplier_id')->constrained('companies')->nullOnDelete();
            }
        });

        Payment::query()
            ->where('payment_type', 'company_payment')
            ->whereNull('company_id')
            ->whereNotNull('purchase_id')
            ->with('purchase:id,company_id')
            ->chunkById(200, function ($payments) {
                foreach ($payments as $payment) {
                    if ($payment->purchase?->company_id) {
                        $payment->update(['company_id' => $payment->purchase->company_id]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            if (Schema::hasColumn('payments', 'company_id')) {
                $table->dropConstrainedForeignId('company_id');
            }
        });
    }
};
