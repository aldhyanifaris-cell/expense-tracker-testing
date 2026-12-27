<?php

namespace Database\Seeders;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    /**
     * Seed a demo account and realistic expense records for evaluation.
     */
    public function run(): void
    {
        $demoUser = User::firstOrCreate(
            ['username' => 'demo@example.com'],
            [
                'password' => Hash::make('password123'),
                'profilePicture' => 'images/profile-picture/default.svg',
            ]
        );

        if (Transaction::where('user', $demoUser->username)->exists()) {
            return;
        }

        $today = now();
        $lastMonth = now()->subMonthNoOverflow();

        $expenses = [
            [
                'expense' => 'Groceries & Supermarket',
                'total' => 145,
                'date' => $today->copy()->startOfMonth()->addDays(1)->format('Y-m-d'),
            ],
            [
                'expense' => 'University Textbooks',
                'total' => 220,
                'date' => $today->copy()->startOfMonth()->addDays(3)->format('Y-m-d'),
            ],
            [
                'expense' => 'Internet & Mobile Plan',
                'total' => 65,
                'date' => $today->copy()->startOfMonth()->addDays(5)->format('Y-m-d'),
            ],
            [
                'expense' => 'Coffee & Campus Lunch',
                'total' => 38,
                'date' => $today->copy()->format('Y-m-d'),
            ],
            [
                'expense' => 'Public Transport Pass',
                'total' => 50,
                'date' => $today->copy()->format('Y-m-d'),
            ],
            [
                'expense' => 'Electricity Utility Bill',
                'total' => 110,
                'date' => $lastMonth->copy()->startOfMonth()->addDays(10)->format('Y-m-d'),
            ],
            [
                'expense' => 'Cloud Hosting Subscription',
                'total' => 45,
                'date' => $lastMonth->copy()->startOfMonth()->addDays(18)->format('Y-m-d'),
            ],
        ];

        foreach ($expenses as $item) {
            Transaction::create([
                'user' => $demoUser->username,
                'expense' => $item['expense'],
                'total' => $item['total'],
                'date' => $item['date'],
            ]);
        }
    }
}
