<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            // Expense categories
            ['name' => 'Food & Dining', 'type' => 'expense', 'icon' => 'restaurant', 'color' => '#FF6B6B'],
            ['name' => 'Transport', 'type' => 'expense', 'icon' => 'directions_car', 'color' => '#4ECDC4'],
            ['name' => 'Housing', 'type' => 'expense', 'icon' => 'home', 'color' => '#45B7D1'],
            ['name' => 'Utilities', 'type' => 'expense', 'icon' => 'bolt', 'color' => '#FFA07A'],
            ['name' => 'Shopping', 'type' => 'expense', 'icon' => 'shopping_bag', 'color' => '#BB8FCE'],
            ['name' => 'Health', 'type' => 'expense', 'icon' => 'medical_services', 'color' => '#F1948A'],
            ['name' => 'Entertainment', 'type' => 'expense', 'icon' => 'movie', 'color' => '#F7DC6F'],
            ['name' => 'Education', 'type' => 'expense', 'icon' => 'school', 'color' => '#85C1E9'],
            ['name' => 'Other Expense', 'type' => 'expense', 'icon' => 'category', 'color' => '#95A5A6'],

            // Income categories
            ['name' => 'Salary', 'type' => 'income', 'icon' => 'payments', 'color' => '#2ECC71'],
            ['name' => 'Freelance', 'type' => 'income', 'icon' => 'work', 'color' => '#27AE60'],
            ['name' => 'Bonus', 'type' => 'income', 'icon' => 'card_giftcard', 'color' => '#1ABC9C'],
            ['name' => 'Investment', 'type' => 'income', 'icon' => 'trending_up', 'color' => '#3498DB'],
            ['name' => 'Other Income', 'type' => 'income', 'icon' => 'attach_money', 'color' => '#58D68D'],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(
                [
                    'user_id' => null,
                    'name' => $category['name'],
                    'type' => $category['type'],
                ],
                [
                    'icon' => $category['icon'],
                    'color' => $category['color'],
                ]
            );
        }
    }
}
