<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SubscriptionCatalogSeeder extends Seeder
{
    /**
     * @var array<string, array{name: string, category: string, entitlement_type?: string}>
     */
    private array $features = [
        'pos.dashboard' => ['name' => 'Dashboard Access', 'category' => 'POS'],
        'pos.software_access' => ['name' => 'POS Software Access', 'category' => 'POS'],
        'ordering.web_qr' => ['name' => 'Web & QR Ordering', 'category' => 'Ordering'],
        'ordering.table_delivery_qr' => ['name' => 'Table-wise & Delivery QR', 'category' => 'Ordering'],
        'tables.management' => ['name' => 'Table Management', 'category' => 'Operations'],
        'tables.multiple' => ['name' => 'Access to Multiple Tables', 'category' => 'Operations', 'entitlement_type' => 'limit'],
        'orders.tracking' => ['name' => 'Order Tracking Facility', 'category' => 'Orders'],
        'orders.processing' => ['name' => 'Order Processing System', 'category' => 'Orders'],
        'menu.food_categories' => ['name' => 'Access to Different Food Categories', 'category' => 'Menu'],
        'menu.all_items' => ['name' => 'Display of All Menu Items', 'category' => 'Menu'],
        'inventory.report' => ['name' => 'Inventory Report (Kitchen & Outsource Material)', 'category' => 'Inventory'],
        'inventory.stock_materials' => ['name' => 'Display of Stock Materials', 'category' => 'Inventory'],
        'inventory.recipe_tracking' => ['name' => 'Inventory & Recipe Tracking', 'category' => 'Inventory'],
        'inventory.advanced' => ['name' => 'Advanced Inventory', 'category' => 'Inventory'],
        'staff.captain_access' => ['name' => 'Captain-based Access', 'category' => 'Staff'],
        'staff.multiple_captains' => ['name' => 'Multiple Captain Availability', 'category' => 'Staff', 'entitlement_type' => 'limit'],
        'support.24_7' => ['name' => '24/7 Support Availability', 'category' => 'Support'],
        'billing.bill_generation' => ['name' => 'Bill Generation', 'category' => 'Billing'],
        'billing.kot_print' => ['name' => 'KOT Management and Print Bill', 'category' => 'Billing'],
        'billing.checkout_invoice' => ['name' => 'Checkout Invoice', 'category' => 'Billing'],
        'billing.pos_access' => ['name' => 'Access to POS Billing', 'category' => 'Billing'],
        'billing.special_request' => ['name' => 'Open Food / Special Request Food Billing', 'category' => 'Billing'],
        'billing.multilingual_kot' => ['name' => 'Multi-language Bill Generation and KOT', 'category' => 'Billing'],
        'billing.whatsapp' => ['name' => 'WhatsApp Billing', 'category' => 'Billing'],
        'billing.multi_language' => ['name' => 'Multi-language Management System', 'category' => 'Billing'],
        'tax.vat_management' => ['name' => 'VAT & Tax Management', 'category' => 'Tax'],
        'payments.multi_method' => ['name' => 'Multi Payment System', 'category' => 'Payments'],
        'payments.online_gateway' => ['name' => 'Online Payment Gateway Integration', 'category' => 'Payments'],
        'payments.split_capture' => ['name' => 'Split Payment Capture and Track', 'category' => 'Payments'],
        'customers.management' => ['name' => 'Customer Management', 'category' => 'Customers'],
        'customers.rewards' => ['name' => 'Customer Reward Points', 'category' => 'Customers'],
        'customers.insights_reports' => ['name' => 'Customer Insights & Reports', 'category' => 'Customers'],
        'settings.management' => ['name' => 'Restaurant Settings', 'category' => 'POS'],
        'integrations.zomato_swiggy' => ['name' => 'Zomato & Swiggy Integration', 'category' => 'Integrations'],
        'integrations.whatsapp_orders' => ['name' => 'WhatsApp Order Management', 'category' => 'Integrations'],
        'users.multiple_login' => ['name' => 'Multiple User Log In Facility', 'category' => 'Staff', 'entitlement_type' => 'limit'],
        'orders.waiting_display' => ['name' => 'Customer Waiting Display', 'category' => 'Orders'],
        'reservations.management' => ['name' => 'Waitlist & Queue Management', 'category' => 'Operations'],
        'reports.sales' => ['name' => 'Sales Report', 'category' => 'Reports'],
        'reports.gst' => ['name' => 'GST Report', 'category' => 'Reports'],
        'reports.outlet_wise' => ['name' => 'Combined & Outlet-wise Reports', 'category' => 'Reports'],
        'reports.profit_loss' => ['name' => 'Profit and Loss Statement', 'category' => 'Reports'],
        'reports.extraction' => ['name' => 'Report Extraction', 'category' => 'Reports'],
        'parking.management' => ['name' => 'Parking Management', 'category' => 'Operations'],
        'kitchen.multi_kitchen_kds' => ['name' => 'Multi Kitchen Management with KDS', 'category' => 'Kitchen'],
        'accounts.management' => ['name' => 'Accounts Management', 'category' => 'Accounts'],
        'training.installation' => ['name' => 'Installation and Training', 'category' => 'Support'],
    ];

    public function run(): void
    {
        $database = DB::connection(config('tenancy.database.central_connection'));
        $now = now();

        $plans = [
            'economy' => ['name' => 'Economy', 'is_selectable' => true, 'display_order' => 1],
            'premium' => ['name' => 'Premium', 'is_selectable' => true, 'display_order' => 2],
            'business' => ['name' => 'Business', 'is_selectable' => true, 'display_order' => 3],
        ];

        foreach ($plans as $code => $plan) {
            $database->table('subscription_plans')->insertOrIgnore([
                'code' => $code,
                'name' => $plan['name'],
                'is_selectable' => $plan['is_selectable'],
                'is_active' => true,
                'display_order' => $plan['display_order'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $planIds = $database->table('subscription_plans')->pluck('id', 'code');
        foreach ($planIds as $planId) {
            $database->table('subscription_plan_versions')->insertOrIgnore([
                'subscription_plan_id' => $planId,
                'version' => 1,
                'is_current' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $versionIds = $database->table('subscription_plan_versions')
            ->where('version', 1)
            ->pluck('id', 'subscription_plan_id');

        foreach ($this->features as $code => $feature) {
            $database->table('subscription_features')->insertOrIgnore([
                'code' => $code,
                'name' => $feature['name'],
                'category' => $feature['category'],
                'entitlement_type' => $feature['entitlement_type'] ?? 'boolean',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
        $featureIds = $database->table('subscription_features')->pluck('id', 'code');

        $monthlyEconomy = [
            'pos.dashboard',
            'tables.management',
            'orders.tracking',
            'menu.food_categories',
            'menu.all_items',
            'inventory.report',
            'staff.captain_access',
            'support.24_7',
            'billing.bill_generation',
            'billing.kot_print',
            'billing.checkout_invoice',
            'training.installation',
            'customers.management',
            'customers.rewards',
        ];

        $monthlyPremium = array_merge($monthlyEconomy, [
            'inventory.stock_materials',
            'ordering.table_delivery_qr',
            'customers.insights_reports',
            'integrations.zomato_swiggy',
            'orders.waiting_display',
            'orders.processing',
            'tables.multiple',
            'inventory.recipe_tracking',
            'staff.multiple_captains',
            'ordering.web_qr',
            'reservations.management',
        ]);

        $monthlyBusiness = array_merge($monthlyPremium, [
            'parking.management',
            'reports.sales',
            'reports.gst',
            'inventory.advanced',
            'billing.pos_access',
            'tax.vat_management',
            'reports.profit_loss',
            'reports.extraction',
            'accounts.management',
            'payments.multi_method',
        ]);

        $annualEconomy = [
            'pos.software_access',
            'ordering.web_qr',
            'tables.management',
            'staff.captain_access',
            'billing.kot_print',
            'tax.vat_management',
            'billing.whatsapp',
            'payments.multi_method',
            'billing.multi_language',
            'reports.sales',
            'reports.gst',
            'parking.management',
            'inventory.report',
            'inventory.advanced',
            'training.installation',
        ];

        $annualPremium = array_merge($annualEconomy, $monthlyPremium, [
            'inventory.recipe_tracking',
            'payments.online_gateway',
            'customers.insights_reports',
            'integrations.zomato_swiggy',
            'integrations.whatsapp_orders',
            'users.multiple_login',
            'billing.special_request',
            'ordering.table_delivery_qr',
            'orders.processing',
            'staff.multiple_captains',
            'tables.multiple',
            'orders.waiting_display',
            'reservations.management',
        ]);

        $annualBusiness = array_merge($annualPremium, $monthlyBusiness, [
            'reports.outlet_wise',
            'billing.multilingual_kot',
            'billing.pos_access',
            'kitchen.multi_kitchen_kds',
            'accounts.management',
            'payments.split_capture',
        ]);

        $packageFeatures = [
            'economy:monthly' => $monthlyEconomy,
            'premium:monthly' => $monthlyPremium,
            'business:monthly' => $monthlyBusiness,
            'economy:yearly' => $annualEconomy,
            'premium:yearly' => $annualPremium,
            'business:yearly' => $annualBusiness,
        ];

        $apiFeatures = [
            'tables.management',
            'orders.tracking',
            'menu.food_categories',
            'menu.all_items',
            'staff.captain_access',
            'billing.bill_generation',
            'billing.checkout_invoice',
            'customers.management',
            'customers.rewards',
            'settings.management',
        ];
        foreach ($packageFeatures as $key => $enabled) {
            $packageFeatures[$key] = array_values(array_unique(array_merge($apiFeatures, $enabled)));
        }

        $prices = [
            'economy:monthly' => 99900,
            'premium:monthly' => 179900,
            'business:monthly' => 279900,
            'economy:yearly' => 999900,
            'premium:yearly' => 1999900,
            'business:yearly' => 2999900,
        ];

        foreach ($prices as $key => $amountPaise) {
            [$planCode, $cycle] = explode(':', $key);
            $versionId = $versionIds[$planIds[$planCode]];

            $database->table('subscription_plan_prices')->insertOrIgnore([
                'subscription_plan_version_id' => $versionId,
                'billing_cycle' => $cycle,
                'amount_paise' => $amountPaise,
                'currency' => 'INR',
                'tax_mode' => 'exclusive',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $priceId = $database->table('subscription_plan_prices')
                ->where('subscription_plan_version_id', $versionId)
                ->where('billing_cycle', $cycle)
                ->value('id');
            $enabledFeatures = array_fill_keys($packageFeatures[$key], true);

            foreach ($this->features as $featureCode => $_feature) {
                $database->table('subscription_plan_entitlements')->insertOrIgnore([
                    'subscription_plan_price_id' => $priceId,
                    'subscription_feature_id' => $featureIds[$featureCode],
                    'value_json' => json_encode(isset($enabledFeatures[$featureCode]), JSON_THROW_ON_ERROR),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
}
