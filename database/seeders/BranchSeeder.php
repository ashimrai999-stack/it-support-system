<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        $branches = [
            ['code' => 'HO',  'name' => 'Head Office'],
            ['code' => 'DHR', 'name' => 'Dharan Branch'],
            ['code' => 'BRT', 'name' => 'Biratnagar Branch'],
        ];

        foreach ($branches as $data) {
            Branch::updateOrCreate(['code' => $data['code']], $data + ['status' => 'active']);
        }
    }
}
