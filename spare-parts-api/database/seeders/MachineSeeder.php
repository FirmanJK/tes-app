<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Machine;

class MachineSeeder extends Seeder
{
    public function run(): void
    {
        $machines = [
            [
                'machine_code' => 'MCH-001',
                'machine_name' => 'CNC Milling Machine',
                'location' => 'Production Floor A',
                'status' => 'active',
            ],
            [
                'machine_code' => 'MCH-002',
                'machine_name' => 'Lathe Machine',
                'location' => 'Production Floor A',
                'status' => 'active',
            ],
            [
                'machine_code' => 'MCH-003',
                'machine_name' => 'Grinding Machine',
                'location' => 'Production Floor B',
                'status' => 'active',
            ],
            [
                'machine_code' => 'MCH-004',
                'machine_name' => 'Hydraulic Press',
                'location' => 'Production Floor B',
                'status' => 'active',
            ],
            [
                'machine_code' => 'MCH-005',
                'machine_name' => 'Assembly Robot',
                'location' => 'Assembly Line 1',
                'status' => 'active',
            ],
        ];

        foreach ($machines as $machine) {
            Machine::create($machine);
        }
    }
}
