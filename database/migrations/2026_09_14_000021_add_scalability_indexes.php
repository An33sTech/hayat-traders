<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // IMPORTANT: add the replacement foreign-key-compatible indexes first.
        // MySQL may be using the existing composite indexes to satisfy the
        // customer_id/supplier_id/product_id foreign keys. Dropping them before
        // a replacement exists raises error 1553.
        Schema::table('customer_ledger_entries', function (Blueprint $table) {
            $table->index(['customer_id', 'entry_date', 'id'], 'cle_party_date_id_idx');
        });
        Schema::table('customer_ledger_entries', function (Blueprint $table) {
            $table->dropIndex('customer_ledger_entries_customer_id_entry_date_index');
        });

        Schema::table('supplier_ledger_entries', function (Blueprint $table) {
            $table->index(['supplier_id', 'entry_date', 'id'], 'sle_party_date_id_idx');
        });
        Schema::table('supplier_ledger_entries', function (Blueprint $table) {
            $table->dropIndex('supplier_ledger_entries_supplier_id_entry_date_index');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->index(['product_id', 'movement_date', 'id'], 'stock_product_date_id_idx');
            $table->index(['movement_date', 'id'], 'stock_date_id_idx');
        });
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropIndex('stock_movements_product_id_movement_date_index');
            $table->dropIndex('stock_movements_movement_date_index');
        });

        Schema::table('scrap_transactions', function (Blueprint $table) {
            $table->index(['transaction_date', 'id'], 'scrap_date_id_idx');
            $table->index(['status', 'transaction_type', 'transaction_date'], 'scrap_status_type_date_idx');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->index(['status', 'invoice_date', 'id'], 'sales_status_date_id_idx');
            $table->index(['customer_id', 'status', 'invoice_date'], 'sales_customer_status_date_idx');
            $table->index(['payment_status', 'initial_payment_method', 'invoice_date'], 'sales_paytype_date_idx');
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->index(['status', 'purchase_date', 'id'], 'purchases_status_date_id_idx');
            $table->index(['supplier_id', 'status', 'purchase_date'], 'purchases_supplier_status_date_idx');
            $table->index(['payment_status', 'initial_payment_method', 'purchase_date'], 'purchases_paytype_date_idx');
        });

        Schema::table('sale_returns', function (Blueprint $table) {
            $table->index(['status', 'return_date', 'sale_id'], 'sale_returns_status_date_sale_idx');
        });

        Schema::table('purchase_returns', function (Blueprint $table) {
            $table->index(['status', 'return_date', 'purchase_id'], 'purchase_returns_status_date_purchase_idx');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->index(['payment_type', 'status', 'payment_date', 'method'], 'payments_type_status_date_method_idx');
            $table->index(['customer_id', 'payment_type', 'status', 'payment_date'], 'payments_customer_type_date_idx');
            $table->index(['supplier_id', 'payment_type', 'status', 'payment_date'], 'payments_supplier_type_date_idx');
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->index(['created_at', 'user_id'], 'audit_date_user_idx');
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->index(['company_id_snapshot', 'sale_id'], 'sale_items_company_sale_idx');
        });

        Schema::table('purchase_items', function (Blueprint $table) {
            $table->index(['company_id_snapshot', 'purchase_id'], 'purchase_items_company_purchase_idx');
        });

        Schema::table('sale_return_items', function (Blueprint $table) {
            $table->index(['company_id_snapshot', 'sale_return_id'], 'sale_ret_items_company_return_idx');
        });

        Schema::table('purchase_return_items', function (Blueprint $table) {
            $table->index(['company_id_snapshot', 'purchase_return_id'], 'purchase_ret_items_company_return_idx');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_return_items', function (Blueprint $table) {
            $table->dropIndex('purchase_ret_items_company_return_idx');
        });
        Schema::table('sale_return_items', function (Blueprint $table) {
            $table->dropIndex('sale_ret_items_company_return_idx');
        });
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->dropIndex('purchase_items_company_purchase_idx');
        });
        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropIndex('sale_items_company_sale_idx');
        });
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropIndex('audit_date_user_idx');
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex('payments_type_status_date_method_idx');
            $table->dropIndex('payments_customer_type_date_idx');
            $table->dropIndex('payments_supplier_type_date_idx');
        });
        Schema::table('purchase_returns', function (Blueprint $table) {
            $table->dropIndex('purchase_returns_status_date_purchase_idx');
        });
        Schema::table('sale_returns', function (Blueprint $table) {
            $table->dropIndex('sale_returns_status_date_sale_idx');
        });
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropIndex('purchases_status_date_id_idx');
            $table->dropIndex('purchases_supplier_status_date_idx');
            $table->dropIndex('purchases_paytype_date_idx');
        });
        Schema::table('sales', function (Blueprint $table) {
            $table->dropIndex('sales_status_date_id_idx');
            $table->dropIndex('sales_customer_status_date_idx');
            $table->dropIndex('sales_paytype_date_idx');
        });
        Schema::table('scrap_transactions', function (Blueprint $table) {
            $table->dropIndex('scrap_date_id_idx');
            $table->dropIndex('scrap_status_type_date_idx');
        });
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->index(['product_id', 'movement_date'], 'stock_movements_product_id_movement_date_index');
            $table->index('movement_date', 'stock_movements_movement_date_index');
        });
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropIndex('stock_product_date_id_idx');
            $table->dropIndex('stock_date_id_idx');
        });
        Schema::table('supplier_ledger_entries', function (Blueprint $table) {
            $table->index(['supplier_id', 'entry_date'], 'supplier_ledger_entries_supplier_id_entry_date_index');
        });
        Schema::table('supplier_ledger_entries', function (Blueprint $table) {
            $table->dropIndex('sle_party_date_id_idx');
        });
        Schema::table('customer_ledger_entries', function (Blueprint $table) {
            $table->index(['customer_id', 'entry_date'], 'customer_ledger_entries_customer_id_entry_date_index');
        });
        Schema::table('customer_ledger_entries', function (Blueprint $table) {
            $table->dropIndex('cle_party_date_id_idx');
        });
    }
};
