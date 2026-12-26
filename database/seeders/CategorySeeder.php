<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $names = ['Hardware', 'Software', 'Network', 'Email & Accounts', 'Printer', 'Other'];

        foreach ($names as $name) {
            Category::updateOrCreate(['name' => $name], ['status' => 'active']);
        }
    }
}
