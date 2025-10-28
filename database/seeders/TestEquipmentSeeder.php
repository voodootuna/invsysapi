<?php

namespace Database\Seeders;

use App\Models\EquipmentItem;
use App\Models\EquipmentAssignment;
use App\Models\EquipmentStatus;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Seeder;

class TestEquipmentSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@test.com')->first();
        $mainWarehouse = Location::where('name', 'Main Warehouse')->first();

        $equipment = [
            [
                'name' => 'Makita XGT 40V Drill',
                'type' => 'power_drill',
                'serial_number' => 'MK-2024-001',
                'purchase_date' => '2024-01-15',
                'notes' => 'Professional grade cordless drill with 2 batteries',
                'assigned_to' => null, // In warehouse
                'location' => $mainWarehouse,
                'status' => 'available',
            ],
            [
                'name' => 'DeWalt 20V Circular Saw',
                'type' => 'circular_saw',
                'serial_number' => 'DW-2024-002',
                'purchase_date' => '2024-02-10',
                'notes' => '7-1/4" blade, includes carrying case',
                'assigned_to' => 'employee@test.com',
                'location' => Location::where('name', 'Construction Site A')->first(),
                'status' => 'assigned',
            ],
            [
                'name' => 'Milwaukee M18 Impact Driver',
                'type' => 'impact_driver',
                'serial_number' => 'MIL-2024-003',
                'purchase_date' => '2024-01-20',
                'notes' => 'High torque impact driver with LED light',
                'assigned_to' => null, // In warehouse
                'location' => $mainWarehouse,
                'status' => 'available',
            ],
            [
                'name' => 'Bosch Professional Angle Grinder',
                'type' => 'angle_grinder',
                'serial_number' => 'BSH-2024-004',
                'purchase_date' => '2024-03-05',
                'notes' => '4.5" disc, variable speed control',
                'assigned_to' => 'contractor@test.com',
                'location' => Location::where('name', 'Construction Site B')->first(),
                'status' => 'assigned',
            ],
            [
                'name' => 'Ridgid Shop Vacuum',
                'type' => 'shop_vacuum',
                'serial_number' => 'RID-2024-005',
                'purchase_date' => '2024-02-28',
                'notes' => '12 gallon wet/dry vacuum with accessories',
                'assigned_to' => null, // In warehouse
                'location' => Location::where('name', 'Secondary Warehouse')->first(),
                'status' => 'maintenance',
            ],
            [
                'name' => 'Stanley FatMax Tape Measure',
                'type' => 'measuring_tool',
                'serial_number' => 'STN-2024-006',
                'purchase_date' => '2024-01-10',
                'notes' => '25ft tape measure with magnetic tip',
                'assigned_to' => 'employee@test.com',
                'location' => Location::where('name', 'Downtown Office')->first(),
                'status' => 'assigned',
            ],
        ];

        foreach ($equipment as $item) {
            // Create equipment item
            $equipmentItem = EquipmentItem::create([
                'name' => $item['name'],
                'type' => $item['type'],
                'serial_number' => $item['serial_number'],
                'purchase_date' => $item['purchase_date'],
                'notes' => $item['notes'],
                'is_active' => true,
            ]);

            // Create assignment
            $assignedUser = $item['assigned_to'] ? User::where('email', $item['assigned_to'])->first() : null;

            EquipmentAssignment::create([
                'equipment_item_id' => $equipmentItem->id,
                'user_id' => $assignedUser?->id,
                'location_id' => $item['location']->id,
                'assigned_at' => now(),
                'assigned_by_user_id' => $admin->id,
            ]);

            // Create status
            EquipmentStatus::create([
                'equipment_item_id' => $equipmentItem->id,
                'status' => $item['status'],
                'condition_notes' => $item['status'] === 'maintenance' ? 'Scheduled for cleaning and inspection' : null,
                'reported_by_user_id' => $admin->id,
            ]);
        }
    }
}