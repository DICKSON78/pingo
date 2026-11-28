<?php

namespace Database\Seeders;

use App\Models\SmsPackage;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SmsPackageSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the owner's own SMS packages.
     */
    public function run(): void
    {
        foreach ([
            ['name' => 'Starter', 'credits' => 100, 'price' => 3000, 'sort_order' => 1],
            ['name' => 'Popular', 'credits' => 500, 'price' => 12500, 'sort_order' => 2],
            ['name' => 'Business', 'credits' => 1000, 'price' => 22000, 'sort_order' => 3],
            ['name' => 'Enterprise', 'credits' => 5000, 'price' => 90000, 'sort_order' => 4],
        ] as $package) {
            SmsPackage::updateOrCreate(['name' => $package['name']], $package);
        }
    }
}
