<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Product;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create 10 fake users
        $users = User::factory(10)->create();

        // Create or reuse the test user
        $testUser = User::firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => bcrypt('password'),
            ]
        );

        // Add the test user to the collection
        $users->push($testUser);

        // Create 100 fake products and distribute them among the users
        Product::factory(100)
            ->recycle($users)
            ->create();

        // A manager account used to test the manager abilities
        $manager = User::firstOrCreate(
            ['email' => 'manager@manager.com'],
            [
                'password' => bcrypt('password'),
                'name' => 'The Manager',
            ]
        );
        $manager->forceFill(['is_manager' => true])->save();
    }
}
