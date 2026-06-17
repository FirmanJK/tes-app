<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\SparePart;

class SparePartSeeder extends Seeder
{
    public function run(): void
    {
        $spareParts = [
            [
                'part_code' => 'BRG-001',
                'part_name' => 'Bearing 6205',
                'category' => 'mechanical',
                'current_stock' => 15,
                'minimum_stock' => 10,
                'price' => 125000,
            ],
            [
                'part_code' => 'BLT-001',
                'part_name' => 'Bolt M10',
                'category' => 'mechanical',
                'current_stock' => 100,
                'minimum_stock' => 50,
                'price' => 5000,
            ],
            [
                'part_code' => 'BRG-005',
                'part_name' => 'Bearing 6210',
                'category' => 'mechanical',
                'current_stock' => 5,
                'minimum_stock' => 10,
                'price' => 175000,
            ],
            [
                'part_code' => 'GSK-001',
                'part_name' => 'Gasket Rubber',
                'category' => 'hydraulic',
                'current_stock' => 8,
                'minimum_stock' => 10,
                'price' => 35000,
            ],
            [
                'part_code' => 'FLT-001',
                'part_name' => 'Oil Filter',
                'category' => 'hydraulic',
                'current_stock' => 25,
                'minimum_stock' => 15,
                'price' => 85000,
            ],
            [
                'part_code' => 'MTR-001',
                'part_name' => 'Electric Motor 2HP',
                'category' => 'electrical',
                'current_stock' => 3,
                'minimum_stock' => 5,
                'price' => 2500000,
            ],
            [
                'part_code' => 'BLT-002',
                'part_name' => 'Bolt M12',
                'category' => 'mechanical',
                'current_stock' => 5,
                'minimum_stock' => 20,
                'price' => 7500,
            ],
            [
                'part_code' => 'GSK-002',
                'part_name' => 'Gasket Metal',
                'category' => 'hydraulic',
                'current_stock' => 20,
                'minimum_stock' => 15,
                'price' => 55000,
            ],
            [
                'part_code' => 'VLV-001',
                'part_name' => 'Pneumatic Valve',
                'category' => 'pneumatic',
                'current_stock' => 12,
                'minimum_stock' => 8,
                'price' => 450000,
            ],
            [
                'part_code' => 'SWC-001',
                'part_name' => 'Limit Switch',
                'category' => 'electrical',
                'current_stock' => 30,
                'minimum_stock' => 20,
                'price' => 125000,
            ],
        ];

        foreach ($spareParts as $part) {
            SparePart::create($part);
        }
    }
}
