<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Category;
use App\Models\Priority;
use App\Models\KnowledgeBaseCategory;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create admin user
        User::create([
            'name' => 'Admin User',
            'email' => 'admin@inkomane.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        // Create agent users
        User::create([
            'name' => 'John Agent',
            'email' => 'agent1@inkomane.com',
            'password' => Hash::make('password'),
            'role' => 'agent',
            'is_active' => true,
        ]);

        User::create([
            'name' => 'Jane Agent',
            'email' => 'agent2@inkomane.com',
            'password' => Hash::make('password'),
            'role' => 'agent',
            'is_active' => true,
        ]);

        // Create customer users
        User::create([
            'name' => 'Customer One',
            'email' => 'customer1@example.com',
            'password' => Hash::make('password'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        User::create([
            'name' => 'Customer Two',
            'email' => 'customer2@example.com',
            'password' => Hash::make('password'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        // Create categories
        $categories = [
            ['name' => 'Technical Support', 'slug' => 'technical-support', 'color' => '#3B82F6'],
            ['name' => 'Billing Issues', 'slug' => 'billing-issues', 'color' => '#EF4444'],
            ['name' => 'Account Management', 'slug' => 'account-management', 'color' => '#10B981'],
            ['name' => 'Feature Request', 'slug' => 'feature-request', 'color' => '#F59E0B'],
            ['name' => 'General Inquiry', 'slug' => 'general-inquiry', 'color' => '#6B7280'],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }

        // Create priorities
        $priorities = [
            ['name' => 'Low', 'slug' => 'low', 'color' => '#6B7280', 'level' => 1, 'sla_hours' => 72],
            ['name' => 'Normal', 'slug' => 'normal', 'color' => '#3B82F6', 'level' => 2, 'sla_hours' => 24],
            ['name' => 'High', 'slug' => 'high', 'color' => '#F59E0B', 'level' => 3, 'sla_hours' => 8],
            ['name' => 'Urgent', 'slug' => 'urgent', 'color' => '#EF4444', 'level' => 4, 'sla_hours' => 2],
        ];

        foreach ($priorities as $priority) {
            Priority::create($priority);
        }

        // Create knowledge base categories
        $kbCategories = [
            ['name' => 'Getting Started', 'slug' => 'getting-started'],
            ['name' => 'Account Settings', 'slug' => 'account-settings'],
            ['name' => 'Billing & Payments', 'slug' => 'billing-payments'],
            ['name' => 'Technical Issues', 'slug' => 'technical-issues'],
            ['name' => 'FAQ', 'slug' => 'faq'],
        ];

        foreach ($kbCategories as $category) {
            KnowledgeBaseCategory::create($category);
        }
    }
}
