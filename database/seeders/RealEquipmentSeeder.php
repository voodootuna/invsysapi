<?php

namespace Database\Seeders;

use App\Models\EquipmentItem;
use App\Models\EquipmentAssignment;
use App\Models\EquipmentStatus;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Seeder;

class RealEquipmentSeeder extends Seeder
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

        // Clear existing equipment data
        EquipmentStatus::truncate();
        EquipmentAssignment::truncate();
        EquipmentItem::truncate();

        $equipment = [
            // Power Tools
            [
                'name' => 'Ponceuse Orbitale Professionnelle',
                'type' => 'sander',
                'serial_number' => 'PON-2024-001',
                'purchase_date' => '2024-01-15',
                'photo_path' => 'equipment/ponceuse.jpg',
                'notes' => 'Ponceuse orbitale avec variateur de vitesse et collecteur de poussière',
                'assigned_to' => null, // Available in warehouse
                'location' => $mainWarehouse,
                'status' => 'available',
            ],
            [
                'name' => 'Perceuse Bosch Professional',
                'type' => 'drill',
                'serial_number' => 'BOS-2024-002',
                'purchase_date' => '2024-02-10',
                'photo_path' => 'equipment/perceuse bosch.jpg',
                'notes' => 'Perceuse-visseuse sans fil 18V avec 2 batteries et chargeur',
                'assigned_to' => $employee->email,
                'location' => $siteA,
                'status' => 'assigned',
            ],
            [
                'name' => 'Perceuse Makita XGT 40V',
                'type' => 'drill',
                'serial_number' => 'MAK-2024-003',
                'purchase_date' => '2024-01-20',
                'photo_path' => 'equipment/perceuse makita.jpg',
                'notes' => 'Perceuse haute performance avec technologie XGT 40V',
                'assigned_to' => $contractor->email,
                'location' => $siteB,
                'status' => 'assigned',
            ],
            [
                'name' => 'Meuleuse Angle Professionnelle',
                'type' => 'grinder',
                'serial_number' => 'GRI-2024-004',
                'purchase_date' => '2024-03-05',
                'photo_path' => 'equipment/grinder 9.jpeg',
                'notes' => 'Meuleuse d\'angle 230mm avec poignée anti-vibration',
                'assigned_to' => $contractor->email,
                'location' => $siteB,
                'status' => 'assigned',
            ],
            [
                'name' => 'Ponceuse Stationnaire Combinée',
                'type' => 'stationary_sander',
                'serial_number' => 'PST-2024-005',
                'purchase_date' => '2024-02-28',
                'photo_path' => 'equipment/ponceuse-stationnaire-a-bande-et-a-disque-390-mm-350-w.jpg',
                'notes' => 'Ponceuse à bande et à disque 390mm - 350W avec support',
                'assigned_to' => null, // Available in warehouse
                'location' => $mainWarehouse,
                'status' => 'available',
            ],
            [
                'name' => 'Petite Ponceuse Delta',
                'type' => 'detail_sander',
                'serial_number' => 'PDE-2024-006',
                'purchase_date' => '2024-01-10',
                'photo_path' => 'equipment/petite ponceuse jaune.jpg',
                'notes' => 'Ponceuse delta pour finitions et angles difficiles',
                'assigned_to' => $employee->email,
                'location' => $office,
                'status' => 'assigned',
            ],

            // Cleaning Equipment
            [
                'name' => 'Compresseur d\'Air Mobile',
                'type' => 'compressor',
                'serial_number' => 'COM-2024-007',
                'purchase_date' => '2024-02-15',
                'photo_path' => 'equipment/compresseur.jpg',
                'notes' => 'Compresseur portable 50L avec accessoires pneumatiques',
                'assigned_to' => null, // Available in warehouse
                'location' => $secondaryWarehouse,
                'status' => 'maintenance',
            ],
            [
                'name' => 'Karcher Nettoyeur Haute Pression F1',
                'type' => 'pressure_washer',
                'serial_number' => 'KAR-2024-008',
                'purchase_date' => '2024-03-01',
                'photo_path' => 'equipment/karcher f1.jpg',
                'notes' => 'Nettoyeur haute pression 160 bars avec enrouleur automatique',
                'assigned_to' => null, // Available in warehouse
                'location' => $mainWarehouse,
                'status' => 'available',
            ],
            [
                'name' => 'Karcher Électrique Compact',
                'type' => 'electric_washer',
                'serial_number' => 'KAE-2024-009',
                'purchase_date' => '2024-02-20',
                'photo_path' => 'equipment/karcher electrique.jpg',
                'notes' => 'Nettoyeur électrique compact pour usage léger',
                'assigned_to' => $employee->email,
                'location' => $office,
                'status' => 'assigned',
            ],

            // Ladders & Access Equipment
            [
                'name' => 'Échelle Double Aluminium',
                'type' => 'ladder_double',
                'serial_number' => 'ECD-2024-010',
                'purchase_date' => '2024-01-25',
                'photo_path' => 'equipment/echelle double.jpg',
                'notes' => 'Échelle double 6m en aluminium avec plateforme de travail',
                'assigned_to' => $contractor->email,
                'location' => $siteA,
                'status' => 'assigned',
            ],
            [
                'name' => 'Échelle Triple Extension',
                'type' => 'ladder_triple',
                'serial_number' => 'ECT-2024-011',
                'purchase_date' => '2024-03-10',
                'photo_path' => 'equipment/echelle triple.jpg',
                'notes' => 'Échelle triple à coulisse hauteur max 8m',
                'assigned_to' => null, // Available in warehouse
                'location' => $mainWarehouse,
                'status' => 'available',
            ],
            [
                'name' => 'Escabeau Professionnel 3m',
                'type' => 'stepladder',
                'serial_number' => 'ESC-2024-012',
                'purchase_date' => '2024-02-05',
                'photo_path' => 'equipment/escabeau-3m.jpeg',
                'notes' => 'Escabeau double accès 3m avec tablette porte-outils',
                'assigned_to' => $contractor->email,
                'location' => $siteB,
                'status' => 'assigned',
            ],

            // Garden & Outdoor Equipment
            [
                'name' => 'Tuyau d\'Arrosage Professionnel 50m',
                'type' => 'garden_hose',
                'serial_number' => 'TUA-2024-013',
                'purchase_date' => '2024-02-12',
                'photo_path' => 'equipment/tuyeau arosage nb5.jpg',
                'notes' => 'Tuyau d\'arrosage 50m avec enrouleur et pistolet multifonction',
                'assigned_to' => null, // Available in warehouse
                'location' => $secondaryWarehouse,
                'status' => 'available',
            ],
            [
                'name' => 'Kit Tuyau d\'Arrosage Complet',
                'type' => 'garden_hose_kit',
                'serial_number' => 'TUK-2024-014',
                'purchase_date' => '2024-01-30',
                'photo_path' => 'equipment/tuyeau arosage nb6.jpg',
                'notes' => 'Kit complet avec tuyau, raccords et accessoires d\'arrosage',
                'assigned_to' => $employee->email,
                'location' => $office,
                'status' => 'assigned',
            ],

            // Electrical Equipment
            [
                'name' => 'Rallonge Électrique Professionnelle 100m',
                'type' => 'extension_cord',
                'serial_number' => 'RAL-2024-015',
                'purchase_date' => '2024-03-15',
                'photo_path' => 'equipment/rallonge 100mt.jpeg',
                'notes' => 'Rallonge électrique 100m sur enrouleur IP44 avec disjoncteur',
                'assigned_to' => $contractor->email,
                'location' => $siteA,
                'status' => 'assigned',
            ],
        ];

        foreach ($equipment as $index => $item) {
            // Create equipment item
            $equipmentItem = EquipmentItem::create([
                'name' => $item['name'],
                'type' => $item['type'],
                'serial_number' => $item['serial_number'],
                'purchase_date' => $item['purchase_date'],
                'photo_path' => $item['photo_path'],
                'notes' => $item['notes'],
                'is_active' => true,
            ]);

            // Create assignment
            $assignedUser = $item['assigned_to'] ? User::where('email', $item['assigned_to'])->first() : null;

            EquipmentAssignment::create([
                'equipment_item_id' => $equipmentItem->id,
                'user_id' => $assignedUser?->id,
                'location_id' => $item['location']->id,
                'assigned_at' => now()->subDays(rand(1, 30)), // Random assignment dates
                'assigned_by_user_id' => $admin->id,
            ]);

            // Create status
            EquipmentStatus::create([
                'equipment_item_id' => $equipmentItem->id,
                'status' => $item['status'],
                'condition_notes' => $item['status'] === 'maintenance' ? 'Maintenance programmée - révision annuelle' : null,
                'reported_by_user_id' => $admin->id,
            ]);
        }

        $this->command->info('Created ' . count($equipment) . ' realistic equipment items with images');
    }
}