<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductPriceHistory;
use App\Models\Scrapper;
use App\Models\Supplier;
use App\Models\User;
use App\Services\CompanyLedgerService;
use App\Services\CustomerLedgerService;
use App\Services\ScrapperLedgerService;
use App\Services\SupplierLedgerService;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $adminUser = User::first();
        $userId = $adminUser?->id;

        $companyLedger = app(CompanyLedgerService::class);
        $customerLedger = app(CustomerLedgerService::class);
        $supplierLedger = app(SupplierLedgerService::class);
        $scrapperLedger = app(ScrapperLedgerService::class);

        $companiesData = [
            [
                'name' => 'AGS',
                'contact_person' => 'Tariq Ahmed',
                'phone' => '021-32565551',
                'address' => 'D-181, Central Avenue, S.I.T.E., Karachi',
                'opening_balance' => 0,
                'opening_balance_type' => 'payable',
                'products' => [
                    ['model' => 'GL-50', 'capacity' => '45', 'voltage' => '12', 'purchase_price' => 11500, 'selling_price' => 13000],
                    ['model' => 'GL-65', 'capacity' => '55', 'voltage' => '12', 'purchase_price' => 13500, 'selling_price' => 15200],
                    ['model' => 'GL-75', 'capacity' => '65', 'voltage' => '12', 'purchase_price' => 15500, 'selling_price' => 17500],
                    ['model' => 'GL-85', 'capacity' => '75', 'voltage' => '12', 'purchase_price' => 17200, 'selling_price' => 19500],
                    ['model' => 'GL-100', 'capacity' => '85', 'voltage' => '12', 'purchase_price' => 19500, 'selling_price' => 22000],
                    ['model' => 'GL-120', 'capacity' => '95', 'voltage' => '12', 'purchase_price' => 22000, 'selling_price' => 24800],
                    ['model' => 'CN-150', 'capacity' => '110', 'voltage' => '12', 'purchase_price' => 26000, 'selling_price' => 29000],
                    ['model' => 'CN-200', 'capacity' => '140', 'voltage' => '12', 'purchase_price' => 34000, 'selling_price' => 38000],
                    ['model' => 'T-1800', 'capacity' => '180', 'voltage' => '12', 'purchase_price' => 48000, 'selling_price' => 53500],
                ],
            ],
            [
                'name' => 'EXIDE',
                'contact_person' => 'Altaf Hashwani',
                'phone' => '021-32567711',
                'address' => 'A-44, Hill Street, S.I.T.E., Karachi',
                'opening_balance' => 0,
                'opening_balance_type' => 'payable',
                'products' => [
                    ['model' => 'NS40', 'capacity' => '40', 'voltage' => '12', 'purchase_price' => 10800, 'selling_price' => 12200],
                    ['model' => 'NS60', 'capacity' => '50', 'voltage' => '12', 'purchase_price' => 12800, 'selling_price' => 14500],
                    ['model' => 'N70', 'capacity' => '65', 'voltage' => '12', 'purchase_price' => 15000, 'selling_price' => 17000],
                    ['model' => 'N100', 'capacity' => '85', 'voltage' => '12', 'purchase_price' => 19200, 'selling_price' => 21800],
                    ['model' => 'N120', 'capacity' => '95', 'voltage' => '12', 'purchase_price' => 22500, 'selling_price' => 25200],
                    ['model' => 'N150', 'capacity' => '120', 'voltage' => '12', 'purchase_price' => 28000, 'selling_price' => 31500],
                    ['model' => 'N200', 'capacity' => '145', 'voltage' => '12', 'purchase_price' => 35000, 'selling_price' => 39000],
                    ['model' => 'HP-180', 'capacity' => '135', 'voltage' => '12', 'purchase_price' => 32000, 'selling_price' => 36000],
                    ['model' => 'TR-2000', 'capacity' => '200', 'voltage' => '12', 'purchase_price' => 52000, 'selling_price' => 58000],
                ],
            ],
            [
                'name' => 'OSAKA',
                'contact_person' => 'Sohail Bashir',
                'phone' => '042-37911021',
                'address' => '14-KM Sheikhupura Road, Lahore',
                'opening_balance' => 0,
                'opening_balance_type' => 'payable',
                'products' => [
                    ['model' => 'P-50S', 'capacity' => '45', 'voltage' => '12', 'purchase_price' => 11200, 'selling_price' => 12800],
                    ['model' => 'P-70S', 'capacity' => '55', 'voltage' => '12', 'purchase_price' => 13200, 'selling_price' => 15000],
                    ['model' => 'P-100S', 'capacity' => '65', 'voltage' => '12', 'purchase_price' => 15200, 'selling_price' => 17200],
                    ['model' => 'P-130S', 'capacity' => '75', 'voltage' => '12', 'purchase_price' => 17000, 'selling_price' => 19200],
                    ['model' => 'P-150S', 'capacity' => '85', 'voltage' => '12', 'purchase_price' => 19000, 'selling_price' => 21500],
                    ['model' => 'P-180S', 'capacity' => '110', 'voltage' => '12', 'purchase_price' => 25500, 'selling_price' => 28500],
                    ['model' => 'P-210S', 'capacity' => '130', 'voltage' => '12', 'purchase_price' => 31000, 'selling_price' => 35000],
                    ['model' => 'MF-65', 'capacity' => '65', 'voltage' => '12', 'purchase_price' => 17800, 'selling_price' => 20200],
                    ['model' => 'TUB-1800', 'capacity' => '180', 'voltage' => '12', 'purchase_price' => 47500, 'selling_price' => 53000],
                ],
            ],
            [
                'name' => 'PHOENIX',
                'contact_person' => 'Khurram Alvi',
                'phone' => '021-35061611',
                'address' => 'Plot 19, Sector 23, Korangi Industrial Area, Karachi',
                'opening_balance' => 0,
                'opening_balance_type' => 'payable',
                'products' => [
                    ['model' => 'XP-50', 'capacity' => '42', 'voltage' => '12', 'purchase_price' => 11000, 'selling_price' => 12500],
                    ['model' => 'XP-70', 'capacity' => '52', 'voltage' => '12', 'purchase_price' => 13000, 'selling_price' => 14800],
                    ['model' => 'XP-90', 'capacity' => '62', 'voltage' => '12', 'purchase_price' => 15000, 'selling_price' => 17000],
                    ['model' => 'UDX-115', 'capacity' => '72', 'voltage' => '12', 'purchase_price' => 16800, 'selling_price' => 19000],
                    ['model' => 'UDX-140', 'capacity' => '82', 'voltage' => '12', 'purchase_price' => 18800, 'selling_price' => 21200],
                    ['model' => 'UDX-180', 'capacity' => '105', 'voltage' => '12', 'purchase_price' => 25000, 'selling_price' => 28000],
                    ['model' => 'UDX-210', 'capacity' => '130', 'voltage' => '12', 'purchase_price' => 31500, 'selling_price' => 35500],
                    ['model' => 'TX-1400', 'capacity' => '140', 'voltage' => '12', 'purchase_price' => 41000, 'selling_price' => 46000],
                    ['model' => 'TX-1800', 'capacity' => '180', 'voltage' => '12', 'purchase_price' => 48000, 'selling_price' => 54000],
                ],
            ],
            [
                'name' => 'DAEWOO',
                'contact_person' => 'Usman Khalid',
                'phone' => '042-35880350',
                'address' => '72-B, Industrial Estate, Kot Lakhpat, Lahore',
                'opening_balance' => 0,
                'opening_balance_type' => 'payable',
                'products' => [
                    ['model' => 'DLS-45', 'capacity' => '40', 'voltage' => '12', 'purchase_price' => 12500, 'selling_price' => 14200],
                    ['model' => 'DLS-55', 'capacity' => '50', 'voltage' => '12', 'purchase_price' => 14200, 'selling_price' => 16200],
                    ['model' => 'DLS-65', 'capacity' => '60', 'voltage' => '12', 'purchase_price' => 16500, 'selling_price' => 18800],
                    ['model' => 'DLS-75', 'capacity' => '70', 'voltage' => '12', 'purchase_price' => 18500, 'selling_price' => 21000],
                    ['model' => 'DLS-85', 'capacity' => '80', 'voltage' => '12', 'purchase_price' => 21000, 'selling_price' => 23800],
                    ['model' => 'DLS-105', 'capacity' => '100', 'voltage' => '12', 'purchase_price' => 26000, 'selling_price' => 29500],
                    ['model' => 'DBS-150', 'capacity' => '135', 'voltage' => '12', 'purchase_price' => 35000, 'selling_price' => 39500],
                    ['model' => 'DBS-200', 'capacity' => '175', 'voltage' => '12', 'purchase_price' => 44000, 'selling_price' => 49500],
                    ['model' => 'DTT-1800', 'capacity' => '180', 'voltage' => '12', 'purchase_price' => 49000, 'selling_price' => 55000],
                ],
            ],
            [
                'name' => 'VOLTA',
                'contact_person' => 'M. Rafiq',
                'phone' => '051-4433101',
                'address' => 'Plot 22, Phase 3, Industrial Estate, Hattar / Islamabad',
                'opening_balance' => 0,
                'opening_balance_type' => 'payable',
                'products' => [
                    ['model' => 'P-40', 'capacity' => '40', 'voltage' => '12', 'purchase_price' => 10500, 'selling_price' => 12000],
                    ['model' => 'P-60', 'capacity' => '50', 'voltage' => '12', 'purchase_price' => 12500, 'selling_price' => 14200],
                    ['model' => 'P-80', 'capacity' => '60', 'voltage' => '12', 'purchase_price' => 14500, 'selling_price' => 16500],
                    ['model' => 'R-100', 'capacity' => '72', 'voltage' => '12', 'purchase_price' => 16500, 'selling_price' => 18800],
                    ['model' => 'R-125', 'capacity' => '82', 'voltage' => '12', 'purchase_price' => 18500, 'selling_price' => 21000],
                    ['model' => 'B-150', 'capacity' => '105', 'voltage' => '12', 'purchase_price' => 24500, 'selling_price' => 27800],
                    ['model' => 'B-180', 'capacity' => '130', 'voltage' => '12', 'purchase_price' => 30500, 'selling_price' => 34500],
                    ['model' => 'Platinum MF-55', 'capacity' => '55', 'voltage' => '12', 'purchase_price' => 15200, 'selling_price' => 17400],
                    ['model' => 'Torpedo TT-2000', 'capacity' => '200', 'voltage' => '12', 'purchase_price' => 51000, 'selling_price' => 57000],
                ],
            ],
            [
                'name' => 'FUJIKA',
                'contact_person' => 'Imran Sheikh',
                'phone' => '051-4433105',
                'address' => 'Industrial Estate, Hattar, Khyber Pakhtunkhwa',
                'opening_balance' => 0,
                'opening_balance_type' => 'payable',
                'products' => [
                    ['model' => 'FJ-45', 'capacity' => '42', 'voltage' => '12', 'purchase_price' => 10200, 'selling_price' => 11800],
                    ['model' => 'FJ-65', 'capacity' => '52', 'voltage' => '12', 'purchase_price' => 12200, 'selling_price' => 13900],
                    ['model' => 'FJ-85', 'capacity' => '62', 'voltage' => '12', 'purchase_price' => 14200, 'selling_price' => 16200],
                    ['model' => 'FJ-105', 'capacity' => '72', 'voltage' => '12', 'purchase_price' => 16200, 'selling_price' => 18400],
                    ['model' => 'FJ-135', 'capacity' => '82', 'voltage' => '12', 'purchase_price' => 18000, 'selling_price' => 20500],
                    ['model' => 'FCR-165', 'capacity' => '100', 'voltage' => '12', 'purchase_price' => 24000, 'selling_price' => 27200],
                    ['model' => 'FCR-195', 'capacity' => '125', 'voltage' => '12', 'purchase_price' => 29500, 'selling_price' => 33500],
                    ['model' => 'FMF-50', 'capacity' => '50', 'voltage' => '12', 'purchase_price' => 14000, 'selling_price' => 16000],
                    ['model' => 'FTT-1600', 'capacity' => '160', 'voltage' => '12', 'purchase_price' => 44000, 'selling_price' => 49500],
                ],
            ],
            [
                'name' => 'BRIDGE',
                'contact_person' => 'Salman Butt',
                'phone' => '042-35754412',
                'address' => 'Gulberg III, Industrial Area, Lahore',
                'opening_balance' => 0,
                'opening_balance_type' => 'payable',
                'products' => [
                    ['model' => 'Blue BB-50', 'capacity' => '45', 'voltage' => '12', 'purchase_price' => 10800, 'selling_price' => 12300],
                    ['model' => 'Blue BB-70', 'capacity' => '55', 'voltage' => '12', 'purchase_price' => 12800, 'selling_price' => 14600],
                    ['model' => 'Blue BB-90', 'capacity' => '65', 'voltage' => '12', 'purchase_price' => 14800, 'selling_price' => 16800],
                    ['model' => 'Blue BB-120', 'capacity' => '85', 'voltage' => '12', 'purchase_price' => 18500, 'selling_price' => 21000],
                    ['model' => 'Blue BB-150', 'capacity' => '105', 'voltage' => '12', 'purchase_price' => 24800, 'selling_price' => 28000],
                    ['model' => 'BHD-200', 'capacity' => '140', 'voltage' => '12', 'purchase_price' => 33000, 'selling_price' => 37500],
                    ['model' => 'BMF-60', 'capacity' => '60', 'voltage' => '12', 'purchase_price' => 16200, 'selling_price' => 18500],
                    ['model' => 'BT-1500', 'capacity' => '150', 'voltage' => '12', 'purchase_price' => 42500, 'selling_price' => 48000],
                    ['model' => 'BT-2000', 'capacity' => '200', 'voltage' => '12', 'purchase_price' => 51500, 'selling_price' => 57500],
                ],
            ],
            [
                'name' => 'CROWN',
                'contact_person' => 'Zeeshan Farooq',
                'phone' => '021-32412855',
                'address' => 'Marriot Road, Market Area, Karachi',
                'opening_balance' => 0,
                'opening_balance_type' => 'payable',
                'products' => [
                    ['model' => 'CA-50', 'capacity' => '45', 'voltage' => '12', 'purchase_price' => 10900, 'selling_price' => 12400],
                    ['model' => 'CA-70', 'capacity' => '55', 'voltage' => '12', 'purchase_price' => 12900, 'selling_price' => 14700],
                    ['model' => 'CA-90', 'capacity' => '65', 'voltage' => '12', 'purchase_price' => 14900, 'selling_price' => 16900],
                    ['model' => 'CA-120', 'capacity' => '85', 'voltage' => '12', 'purchase_price' => 18600, 'selling_price' => 21200],
                    ['model' => 'CHD-160', 'capacity' => '110', 'voltage' => '12', 'purchase_price' => 25200, 'selling_price' => 28500],
                    ['model' => 'CHD-220', 'capacity' => '145', 'voltage' => '12', 'purchase_price' => 34500, 'selling_price' => 39000],
                    ['model' => 'CR-1400', 'capacity' => '140', 'voltage' => '12', 'purchase_price' => 41500, 'selling_price' => 47000],
                    ['model' => 'CR-1800', 'capacity' => '180', 'voltage' => '12', 'purchase_price' => 48500, 'selling_price' => 54500],
                    ['model' => 'CR-2200', 'capacity' => '220', 'voltage' => '12', 'purchase_price' => 56000, 'selling_price' => 63000],
                ],
            ],
        ];

        foreach ($companiesData as $cData) {
            $company = Company::updateOrCreate(
                ['name' => $cData['name']],
                [
                    'contact_person' => $cData['contact_person'],
                    'phone' => $cData['phone'],
                    'address' => $cData['address'],
                    'opening_balance' => $cData['opening_balance'],
                    'opening_balance_type' => $cData['opening_balance_type'],
                    'is_active' => true,
                ]
            );

            if ($userId) {
                $companyLedger->syncOpeningBalance($company, $userId);
            }

            foreach ($cData['products'] as $pData) {
                $product = Product::updateOrCreate(
                    [
                        'company_id' => $company->id,
                        'model' => $pData['model'],
                    ],
                    [
                        'capacity' => $pData['capacity'],
                        'voltage' => $pData['voltage'],
                        'purchase_price' => $pData['purchase_price'],
                        'selling_price' => $pData['selling_price'],
                        'current_stock' => 0,
                        'low_stock_level' => 5,
                        'is_active' => true,
                    ]
                );

                ProductPriceHistory::create([
                    'product_id' => $product->id,
                    'purchase_price' => $product->purchase_price,
                    'selling_price' => $product->selling_price,
                    'changed_by' => $userId,
                    'effective_at' => now(),
                    'note' => 'Initial catalog price',
                ]);
            }
        }

        // =========================================================================
        // 2. 5 EXAMPLE CUSTOMERS WITH DIFFERENT BALANCES
        // =========================================================================
        $customersData = [
            [
                'name' => 'Al-Madina Autos & Battery Service',
                'business_name' => 'Al-Madina Autos',
                'mobile' => '0300-1234567',
                'address' => 'Shop # 12, Main Korangi Road, Sector 33, Karachi',
                'opening_balance' => 85000,
                'opening_balance_type' => 'receivable', // Owes money (Udhaar)
            ],
            [
                'name' => 'Khan Brothers Battery Centre',
                'business_name' => 'Khan Brothers Battery',
                'mobile' => '0333-9876543',
                'address' => 'Supermarket Market, Liaquatabad, Karachi',
                'opening_balance' => 42500,
                'opening_balance_type' => 'receivable', // Owes money
            ],
            [
                'name' => 'Bilal Solar & Electric Store',
                'business_name' => 'Bilal Solar Solutions',
                'mobile' => '0321-4567890',
                'address' => 'Shop # 4, Regal Electronic Market, Saddar, Karachi',
                'opening_balance' => 15000,
                'opening_balance_type' => 'payable', // Advance deposit / credit balance
            ],
            [
                'name' => 'Tariq Auto Workshop & Electric',
                'business_name' => 'Tariq Auto Workshop',
                'mobile' => '0345-6789012',
                'address' => 'Block 2, Commercial Area, Nazimabad, Karachi',
                'opening_balance' => 110000,
                'opening_balance_type' => 'receivable', // Large debit balance
            ],
            [
                'name' => 'Usman Cash Battery Dealer',
                'business_name' => 'Usman Motors',
                'mobile' => '0312-3456789',
                'address' => 'Gate # 2, S.I.T.E. Area, Karachi',
                'opening_balance' => 0,
                'opening_balance_type' => 'receivable', // Clean zero balance
            ],
        ];

        foreach ($customersData as $custData) {
            $customer = Customer::updateOrCreate(
                ['mobile' => $custData['mobile']],
                [
                    'name' => $custData['name'],
                    'business_name' => $custData['business_name'],
                    'address' => $custData['address'],
                    'opening_balance' => $custData['opening_balance'],
                    'opening_balance_type' => $custData['opening_balance_type'],
                    'is_active' => true,
                ]
            );

            if ($userId) {
                $customerLedger->syncOpeningBalance($customer, $userId);
            }
        }

        // =========================================================================
        // 3. 5 EXAMPLE SUPPLIERS WITH DIFFERENT BALANCES
        // =========================================================================
        $suppliersData = [
            [
                'name' => 'Karachi Battery Corporation',
                'business_name' => 'Karachi Battery Corp',
                'mobile' => '0301-2233445',
                'address' => 'Plot 45, Marriot Road, Wholesale Market, Karachi',
                'opening_balance' => 250000,
                'opening_balance_type' => 'payable', // We owe supplier
            ],
            [
                'name' => 'National Acid & Lead Traders',
                'business_name' => 'National Acid Traders',
                'mobile' => '0322-8877665',
                'address' => 'Warehouse 12, Shershah Industrial Area, Karachi',
                'opening_balance' => 85000,
                'opening_balance_type' => 'payable', // We owe supplier
            ],
            [
                'name' => 'Allied Auto Spares Wholesale',
                'business_name' => 'Allied Spares & Accessories',
                'mobile' => '0331-5544332',
                'address' => 'Plaza Square, M.A. Jinnah Road, Karachi',
                'opening_balance' => 40000,
                'opening_balance_type' => 'receivable', // Advance given to supplier
            ],
            [
                'name' => 'Pak Chemical & Distilled Water Co.',
                'business_name' => 'Pak Chemicals & Acid',
                'mobile' => '0344-9988776',
                'address' => 'Hawkesbay Road, New Truck Stand, Karachi',
                'opening_balance' => 135000,
                'opening_balance_type' => 'payable', // We owe supplier
            ],
            [
                'name' => 'Universal Battery Terminals & Cable Co.',
                'business_name' => 'Universal Terminals',
                'mobile' => '0313-1122334',
                'address' => 'Shop # 8, Badami Bagh Auto Market, Lahore',
                'opening_balance' => 0,
                'opening_balance_type' => 'payable', // Clean zero balance
            ],
        ];

        foreach ($suppliersData as $supData) {
            $supplier = Supplier::updateOrCreate(
                ['mobile' => $supData['mobile']],
                [
                    'name' => $supData['name'],
                    'business_name' => $supData['business_name'],
                    'address' => $supData['address'],
                    'opening_balance' => $supData['opening_balance'],
                    'opening_balance_type' => $supData['opening_balance_type'],
                    'is_active' => true,
                ]
            );

            if ($userId) {
                $supplierLedger->syncOpeningBalance($supplier, $userId);
            }
        }

        // =========================================================================
        // 4. 5 EXAMPLE SCRAPPERS WITH DIFFERENT BALANCES
        // =========================================================================
        $scrappersData = [
            [
                'name' => 'Haji Aslam Scrap Merchant',
                'business_name' => 'Aslam Lead & Scrap',
                'mobile' => '0300-7766554',
                'address' => 'Old Kabari Market, Shershah, Karachi',
                'opening_balance' => 65000,
                'opening_balance_type' => 'payable', // We owe scrapper for scrap
            ],
            [
                'name' => 'Rehman Metal & Lead Recyclers',
                'business_name' => 'Rehman Metals',
                'mobile' => '0321-3322110',
                'address' => 'Naval Colony, Hub River Road, Karachi',
                'opening_balance' => 28000,
                'opening_balance_type' => 'receivable', // Advance given to scrapper
            ],
            [
                'name' => 'Bismillah Old Battery Traders',
                'business_name' => 'Bismillah Scrap Store',
                'mobile' => '0334-4455667',
                'address' => 'Plot 88, Sector 4, Baldia Town, Karachi',
                'opening_balance' => 95000,
                'opening_balance_type' => 'payable', // We owe scrapper
            ],
            [
                'name' => 'Malik & Sons Scrap Corporation',
                'business_name' => 'Malik Scrap Metals',
                'mobile' => '0342-6677889',
                'address' => 'Chakiwara Road, Lyari, Karachi',
                'opening_balance' => 15000,
                'opening_balance_type' => 'receivable', // Scrapper owes us / advance
            ],
            [
                'name' => 'Shaheen Scrap Centre',
                'business_name' => 'Shaheen Kabari',
                'mobile' => '0315-9988112',
                'address' => 'Gate # 3, New Truck Stand, Maripur Road, Karachi',
                'opening_balance' => 0,
                'opening_balance_type' => 'payable', // Clean zero balance
            ],
        ];

        foreach ($scrappersData as $scrData) {
            $scrapper = Scrapper::updateOrCreate(
                ['mobile' => $scrData['mobile']],
                [
                    'name' => $scrData['name'],
                    'business_name' => $scrData['business_name'],
                    'address' => $scrData['address'],
                    'opening_balance' => $scrData['opening_balance'],
                    'opening_balance_type' => $scrData['opening_balance_type'],
                    'is_active' => true,
                ]
            );

            if ($userId) {
                $scrapperLedger->syncOpeningBalance($scrapper, $userId);
            }
        }
    }
}
