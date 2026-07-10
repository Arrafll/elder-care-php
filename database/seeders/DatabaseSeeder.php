<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\SubscriptionPackage;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create Admin User
        User::create([
            'name' => 'Admin ElderlyCare',
            'email' => 'admin@elderlycare.com',
            'phone' => '08123456789',
            'password' => 'password123',
            'role' => 'admin',
            'is_active' => true,
        ]);

        // Create Demo Customer User
        User::create([
            'name' => 'John Customer',
            'email' => 'customer@eldercare.com',
            'phone' => '08123456780',
            'password' => 'password123',
            'role' => 'customer',
            'is_active' => true,
        ]);

        // Create Demo Caregiver User
        User::create([
            'name' => 'Jane Caregiver',
            'email' => 'caregiver@eldercare.com',
            'phone' => '08123456781',
            'password' => 'password123',
            'role' => 'caregiver',
            'is_active' => true,
        ]);

        // Create Subscription Packages
        SubscriptionPackage::create([
            'name' => 'Basic',
            'description' => 'Basic elderly care package with essential features',
            'duration_days' => 30,
            'price' => 150000,
            'features' => [
                'Daily activity monitoring',
                'Basic health tracking',
                '1 scheduled visit per week',
                'Email support',
            ],
            'is_active' => true,
            'max_elderly' => 1,
            'sort_order' => 1,
        ]);

        SubscriptionPackage::create([
            'name' => 'Premium',
            'description' => 'Premium care package with advanced features and more visits',
            'duration_days' => 30,
            'price' => 350000,
            'features' => [
                'Daily activity monitoring',
                'Advanced health tracking',
                '3 scheduled visits per week',
                'Mood tracking & reports',
                'Priority support',
                'Health data analytics',
            ],
            'is_active' => true,
            'max_elderly' => 3,
            'sort_order' => 2,
        ]);

        SubscriptionPackage::create([
            'name' => 'Enterprise',
            'description' => 'Full-service care package for families with multiple elderly members',
            'duration_days' => 30,
            'price' => 750000,
            'features' => [
                'Unlimited activity monitoring',
                'Comprehensive health tracking',
                'Daily scheduled visits',
                'Mood tracking & detailed reports',
                '24/7 priority support',
                'Health data analytics & alerts',
                'Dedicated caregiver',
                'Emergency response coordination',
            ],
            'is_active' => true,
            'max_elderly' => 10,
            'sort_order' => 3,
        ]);

        SubscriptionPackage::create([
            'name' => 'Trial',
            'description' => 'Free 7-day trial to explore our services',
            'duration_days' => 7,
            'price' => 0,
            'features' => [
                'Basic activity monitoring',
                'Basic health tracking',
                '1 introductory visit',
            ],
            'is_active' => true,
            'max_elderly' => 1,
            'sort_order' => 0,
        ]);
    }
}
