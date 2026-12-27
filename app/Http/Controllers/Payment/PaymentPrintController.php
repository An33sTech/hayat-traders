<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\Request;

class PaymentPrintController extends Controller
{
    public function show(Request $request, Payment $payment)
    {
        $permission = match ($payment->payment_type) {
            'customer_receipt', 'customer_credit_settlement' => 'customers.view',
            'supplier_payment', 'supplier_general_payment', 'supplier_receivable_settlement' => 'suppliers.view',
            'company_payment' => 'companies.view',
            default => null,
        };

        abort_unless($permission && $request->user()->hasPermission('payments.view')
            && $request->user()->hasPermission($permission), 403);

        $payment->load([
            'company',
            'customer',
            'supplier',
            'sale',
            'purchase.company',
            'purchase.supplier',
            'companyInvoice',
            'generalPurchase',
            'creator',
            'voider',
        ]);

        return view('payments.print', compact('payment'));
    }
}
