<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

class TestLocationSeeder extends Seeder
{
    public function run(): void
    {
        $locations = [
            ['name' => 'Main Warehouse', 'type' => 'warehouse', 'address' => '123 Storage Ave, Industrial Zone'],
            ['name' => 'Secondary Warehouse', 'type' => 'warehouse', 'address' => '456 Depot St, West District'],
            ['name' => 'Downtown Office', 'type' => 'office', 'address' => '789 Business Blvd, Suite 100'],
            ['name' => 'Construction Site A', 'type' => 'job_site', 'address' => 'Highway 101 Extension Project'],
            ['name' => 'Construction Site B', 'type' => 'job_site', 'address' => 'Riverside Development Area'],
            ['name' => 'Client ABC Corp', 'type' => 'client', 'address' => '321 Corporate Way'],
        ];

        foreach ($locations as $location) {
            Location::create([
                'name' => $location['name'],
                'type' => $location['type'],
                'address' => $location['address'],
                'is_active' => true,
            ]);
        }
    }
}