<?php

namespace Database\Seeders;

use App\Models\EquipmentItem;
use App\Models\EquipmentRequest;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Seeder;

class TestRequestSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@test.com')->first();
        $employee = User::where('email', 'employee@test.com')->first();
        $contractor = User::where('email', 'contractor@test.com')->first();

        $mainWarehouse = Location::where('name', 'Main Warehouse')->first();
        $siteA = Location::where('name', 'Construction Site A')->first();
        $siteB = Location::where('name', 'Construction Site B')->first();
        $office = Location::where('name', 'Downtown Office')->first();
        $secondaryWarehouse = Location::where('name', 'Secondary Warehouse')->first();

        // Get some available equipment for requests
        $availableEquipment = EquipmentItem::whereHas('assignment', function($query) {
            $query->whereNull('user_id'); // Equipment in warehouse (available)
        })->get();

        // Clear existing requests
        EquipmentRequest::truncate();

        // Create realistic movement requests
        $requests = [
            [
                'equipment_name' => 'Ponceuse Orbitale Professionnel',
                'requested_by' => $employee,
                'to_user' => $employee,
                'to_location' => $siteA,
                'reason' => 'Besoin pour finition des meubles sur le chantier Site A',
                'urgent' => false,
                'created_days_ago' => 2,
            ],
            [
                'equipment_name' => 'Échelle Triple Extension',
                'requested_by' => $contractor,
                'to_user' => $contractor,
                'to_location' => $siteB,
                'reason' => 'Travaux en hauteur prévus cette semaine - urgent',
                'urgent' => true,
                'created_days_ago' => 1,
            ],
            [
                'equipment_name' => 'Karcher Nettoyeur Haute Pression F1',
                'requested_by' => $employee,
                'to_user' => null, // Moving to different location without user assignment
                'to_location' => $office,
                'reason' => 'Nettoyage des bureaux et façade du bâtiment',
                'urgent' => false,
                'created_days_ago' => 3,
            ],
        ];

        foreach ($requests as $requestData) {
            // Find the equipment by name
            $equipment = EquipmentItem::where('name', 'LIKE', '%' . $requestData['equipment_name'] . '%')->first();

            if (!$equipment) {
                $this->command->warn("Equipment not found: " . $requestData['equipment_name']);
                continue;
            }

            // Get current assignment to populate from_ fields
            $currentAssignment = $equipment->assignment;

            if (!$currentAssignment) {
                $this->command->warn("No current assignment for: " . $requestData['equipment_name']);
                continue;
            }

            EquipmentRequest::create([
                'equipment_item_id' => $equipment->id,
                'from_user_id' => $currentAssignment->user_id,
                'from_location_id' => $currentAssignment->location_id,
                'to_user_id' => $requestData['requested_by']->id, // The person requesting
                'to_location_id' => $requestData['to_location']->id,
                'reason' => $requestData['reason'],
                'requested_at' => now()->subDays($requestData['created_days_ago'])->subHours(rand(1, 12)),
            ]);
        }

        $this->command->info('Created ' . count($requests) . ' movement requests for realistic equipment');
    }
}