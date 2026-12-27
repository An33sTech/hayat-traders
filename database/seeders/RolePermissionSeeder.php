<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'Dashboard' => [
                'dashboard.view' => 'View Dashboard',
            ],
            'Users' => [
                'users.view' => 'View Users',
                'users.create' => 'Create Users',
                'users.update' => 'Update Users',
                'users.toggle' => 'Enable / Disable Users',
            ],
            'Roles & Permissions' => [
                'roles.view' => 'View Roles',
                'roles.create' => 'Create Roles',
                'roles.update' => 'Update Roles',
            ],
            'Audit' => [
                'audit.view' => 'View Activity & Audit Logs',
            ],
            'Companies' => [
                'companies.view' => 'View Battery Companies',
                'companies.manage' => 'Manage Battery Companies',
            ],
            'Products' => [
                'products.view' => 'View Battery Products',
                'products.manage' => 'Manage Battery Products',
                'products.prices' => 'Manage Product Prices',
            ],
            'Customers' => [
                'customers.view' => 'View Customers',
                'customers.manage' => 'Manage Customers',
            ],
            'Suppliers' => [
                'suppliers.view' => 'View Suppliers',
                'suppliers.manage' => 'Manage Suppliers',
            ],
            'Scrappers' => [
                'scrappers.view' => 'View Scrappers',
                'scrappers.manage' => 'Manage Scrappers',
            ],
            'Stock' => [
                'stock.view' => 'View Stock',
                'stock.adjust' => 'Adjust Stock',
            ],
            'Claims' => [
                'claims.view' => 'View Claims & Stock',
                'claims.create' => 'Create Claim Invoices',
                'claims.replace' => 'Issue Claim Replacement',
                'claims.dispatch' => 'Dispatch Claims to Company',
                'claims.settle' => 'Settle Claims / Process Decisions',
                'claims.print' => 'Print Claim Documents & Challans',
            ],
            'Sales' => [
                'sales.view' => 'View Sales Invoices',
                'sales.create' => 'Create Sales Invoices',
                'sales.update' => 'Edit Sales Invoices',
                'sales.return' => 'Process Sales Returns',
                'sales.return.void' => 'Void Sales Returns',
                'sales.print' => 'Print Sales Invoices',
                'sales.cancel' => 'Cancel Sales Invoices',
            ],
            'Purchases' => [
                'purchases.view' => 'View Purchases',
                'purchases.create' => 'Create Purchases',
                'purchases.update' => 'Edit Purchases',
                'purchases.return' => 'Process Purchase Returns',
                'purchases.return.void' => 'Void Purchase Returns',
                'purchases.cancel' => 'Cancel Purchases',
            ],
            'Payments' => [
                'payments.view' => 'View Payments',
                'payments.receive' => 'Receive Customer Payments',
                'payments.make' => 'Make Supplier Payments',
                'payments.settle' => 'Settle Customer / Supplier Account Credits',
                'payments.void' => 'Void Customer / Supplier Payments',
            ],
            'Expenses' => [
                'expenses.view' => 'View Expenses',
                'expenses.create' => 'Record Expenses',
                'expenses.void' => 'Void Expenses',
            ],
            'Account Adjustments' => [
                'account_adjustments.view' => 'View Account Adjustments',
                'account_adjustments.create' => 'Create Account Adjustments',
                'account_adjustments.void' => 'Void Account Adjustments',
            ],
            'Scrap' => [
                'scrap.view' => 'View Scrap',
                'scrap.purchase' => 'Purchase / Receive Scrap',
                'scrap.sell' => 'Sell Scrap',
                'scrap.adjust' => 'Adjust Scrap Stock',
                'scrap.void' => 'Void Scrap Transactions',
            ],
            'Price Lists' => [
                'price_lists.view' => 'View Company Price Lists',
                'price_lists.manage' => 'Manage Company Price Lists',
            ],
            'Incentives' => [
                'incentives.view' => 'View Company Incentives',
                'incentives.manage' => 'Manage Company Incentives',
                'incentives.post' => 'Post Actual Incentives to Ledger',
            ],
            'Reports' => [
                'reports.view' => 'View Reports',
                'reports.daily' => 'View Daily Closing Report',
            ],
            'Settings' => [
                'settings.manage' => 'Manage System Settings',
            ],
        ];

        foreach ($permissions as $group => $items) {
            foreach ($items as $slug => $name) {
                Permission::updateOrCreate(
                    ['slug' => $slug],
                    ['name' => $name, 'group' => $group]
                );
            }
        }

        $roles = [
            'owner' => ['Owner', 'Full system access'],
            'manager' => ['Manager', 'Operational management access'],
            'sales-operator' => ['Sales Operator', 'Sales, customers and receipts'],
            'stock-operator' => ['Stock Operator', 'Purchases, products, stock and scrap'],
            'accounts' => ['Accounts', 'Ledgers, payments and financial reports'],
        ];

        foreach ($roles as $slug => [$name, $description]) {
            Role::updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'description' => $description, 'is_system' => true]
            );
        }

        $owner = Role::where('slug', 'owner')->firstOrFail();
        $owner->permissions()->sync(Permission::pluck('id'));

        $assignments = [
            'manager' => Permission::whereNotIn('slug', [
                'roles.create',
                'roles.update',
                'settings.manage',
            ])->pluck('id'),
            'sales-operator' => Permission::whereIn('slug', [
                'dashboard.view',
                'companies.view',
                'products.view',
                'customers.view',
                'customers.manage',
                'scrappers.view',
                'sales.view',
                'sales.create',
                'sales.update',
                'sales.return',
                'sales.print',
                'payments.view',
                'payments.receive',
                'stock.view',
                'scrap.view',
                'reports.daily',
                'claims.view',
                'claims.create',
                'claims.replace',
                'claims.print',
            ])->pluck('id'),
            'stock-operator' => Permission::whereIn('slug', [
                'dashboard.view',
                'companies.view',
                'products.view',
                'products.manage',
                'products.prices',
                'suppliers.view',
                'suppliers.manage',
                'scrappers.view',
                'scrappers.manage',
                'stock.view',
                'stock.adjust',
                'purchases.view',
                'purchases.create',
                'purchases.update',
                'purchases.return',
                'scrap.view',
                'scrap.purchase',
                'scrap.sell',
                'scrap.adjust',
                'scrap.void',
                'price_lists.view',
                'price_lists.manage',
                'reports.daily',
                'claims.view',
                'claims.create',
                'claims.replace',
                'claims.dispatch',
                'claims.settle',
                'claims.print',
            ])->pluck('id'),
            'accounts' => Permission::whereIn('slug', [
                'dashboard.view',
                'customers.view',
                'suppliers.view',
                'scrappers.view',
                'sales.view',
                'purchases.view',
                'payments.view',
                'payments.receive',
                'payments.make',
                'payments.settle',
                'payments.void',
                'account_adjustments.view',
                'account_adjustments.create',
                'account_adjustments.void',
                'expenses.view',
                'expenses.create',
                'expenses.void',
                'incentives.view',
                'incentives.manage',
                'incentives.post',
                'reports.view',
                'reports.daily',
                'audit.view',
                'price_lists.view',
                'claims.view',
                'claims.settle',
                'claims.print',
            ])->pluck('id'),
        ];

        foreach ($assignments as $slug => $permissionIds) {
            Role::where('slug', $slug)->firstOrFail()->permissions()->sync($permissionIds);
        }
    }
}
