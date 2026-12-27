<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->unsignedBigInteger('company_id_snapshot')->nullable()->after('product_id')->index();
        });

        Schema::table('purchase_return_items', function (Blueprint $table) {
            $table->unsignedBigInteger('company_id_snapshot')->nullable()->after('product_id')->index();
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->unsignedBigInteger('company_id_snapshot')->nullable()->after('product_id')->index();
        });

        Schema::table('sale_return_items', function (Blueprint $table) {
            $table->unsignedBigInteger('company_id_snapshot')->nullable()->after('product_id')->index();
        });

        // Preserve historical classification using the stored company-name snapshot
        // wherever possible. If a legacy row cannot be matched by name, fall back to
        // the product's current company so existing installations can be upgraded.
        foreach (['purchase_items', 'sale_items'] as $table) {
            DB::table($table)->orderBy('id')->chunkById(500, function ($rows) use ($table) {
                foreach ($rows as $row) {
                    $companyId = DB::table('companies')
                        ->where('name', $row->company_name_snapshot)
                        ->value('id');

                    $companyId ??= DB::table('products')->where('id', $row->product_id)->value('company_id');

                    DB::table($table)->where('id', $row->id)->update([
                        'company_id_snapshot' => $companyId,
                    ]);
                }
            });
        }

        DB::table('purchase_return_items')->orderBy('id')->chunkById(500, function ($rows) {
            foreach ($rows as $row) {
                $companyId = DB::table('purchase_items')
                    ->where('id', $row->purchase_item_id)
                    ->value('company_id_snapshot');

                $companyId ??= DB::table('products')->where('id', $row->product_id)->value('company_id');

                DB::table('purchase_return_items')->where('id', $row->id)->update([
                    'company_id_snapshot' => $companyId,
                ]);
            }
        });

        DB::table('sale_return_items')->orderBy('id')->chunkById(500, function ($rows) {
            foreach ($rows as $row) {
                $companyId = DB::table('sale_items')
                    ->where('id', $row->sale_item_id)
                    ->value('company_id_snapshot');

                $companyId ??= DB::table('products')->where('id', $row->product_id)->value('company_id');

                DB::table('sale_return_items')->where('id', $row->id)->update([
                    'company_id_snapshot' => $companyId,
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('sale_return_items', function (Blueprint $table) {
            $table->dropColumn('company_id_snapshot');
        });
        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropColumn('company_id_snapshot');
        });
        Schema::table('purchase_return_items', function (Blueprint $table) {
            $table->dropColumn('company_id_snapshot');
        });
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->dropColumn('company_id_snapshot');
        });
    }
};
