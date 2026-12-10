<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetType;
use App\Models\Campus;
use App\Models\OrgUnit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $campuses = Campus::query()->get()->keyBy('code');
            $orgUnits = OrgUnit::query()->get()->keyBy('name');

            $records = [
                ...$this->campusBuildingRecords(),
                ...$this->landRecords(),
                ...$this->commercialPropertyRecords(),
                ...$this->agriculturalPropertyRecords(),
                ...$this->equipmentRecords(),
                ...$this->vehicleRecords(),
            ];

            foreach ($records as $record) {
                $campus = $campuses->get($record['campus_code']);
                $orgUnit = $orgUnits->get($record['org_unit']);

                if (! $campus || ! $orgUnit) {
                    continue;
                }

                $category = AssetCategory::query()->firstOrCreate(['name' => $record['category']]);
                $type = AssetType::query()->firstOrCreate([
                    'asset_category_id' => $category->id,
                    'name' => $record['type'],
                ]);

                Asset::query()->updateOrCreate(
                    ['reference' => $record['reference']],
                    [
                        'name' => $record['name'],
                        'campus_id' => $campus->id,
                        'org_unit_id' => $orgUnit->id,
                        'asset_category_id' => $category->id,
                        'asset_type_id' => $type->id,
                        'status' => $record['status'] ?? 'Active',
                        'condition' => $record['condition'] ?? 'Good',
                        'acquired_at' => $record['acquired_at'] ?? null,
                        'is_ict' => false,
                        'serial_number' => $record['serial_number'] ?? null,
                        'make' => $record['make'] ?? null,
                        'model' => $record['model'] ?? null,
                        'building' => $record['building'] ?? null,
                        'room' => $record['room'] ?? null,
                        'latitude' => $record['latitude'],
                        'longitude' => $record['longitude'],
                        'custodian' => $record['custodian'] ?? null,
                        'operational_status' => $record['operational_status'] ?? 'Operational',
                        'purchase_cost' => $record['purchase_cost'] ?? null,
                        'supplier' => $record['supplier'] ?? null,
                        'specifications' => $record['specifications'],
                    ],
                );
            }
        });
    }

    /** @return list<array<string, mixed>> */
    private function campusBuildingRecords(): array
    {
        return [
            $this->building('BLD-MAIN-001', 'MAIN', 'Faculty of Engineering Main Block', 'Academic Building', 'Facilities Office', 0.5452500, 34.0251800, 3, 4850, 2011, 'Fully occupied', 'Engineering teaching, laboratories and offices'),
            $this->building('BLD-NAG-001', 'NAG', 'Science and Education Complex', 'Academic Building', 'Facilities Office', 0.7702100, 34.0263300, 2, 3260, 2014, 'Partially occupied', 'Lecture rooms, science laboratories and academic offices'),
            $this->building('BLD-ARP-001', 'ARP', 'Agriculture Teaching Block', 'Academic Building', 'Facilities Office', 1.7802700, 33.6252400, 2, 2910, 2013, 'Fully occupied', 'Agricultural sciences teaching and research offices'),
            $this->building('BLD-NAM-001', 'NAM', 'Natural Resources Academic Block', 'Academic Building', 'Facilities Office', 1.0127200, 32.9502600, 2, 2480, 2012, 'Fully occupied', 'Forestry and natural resources teaching facilities'),
            $this->building('BLD-MBL-001', 'MBL', 'Health Sciences Teaching Centre', 'Academic Building', 'Facilities Office', 1.0807600, 34.1752600, 4, 5180, 2016, 'Fully occupied', 'Clinical teaching rooms, skills laboratories and offices'),
            $this->building('BLD-PAL-001', 'PAL', 'Management Sciences Block', 'Academic Building', 'Facilities Office', 1.1677200, 33.7102100, 2, 2360, 2018, 'Partially occupied', 'Management teaching rooms and administrative offices'),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function landRecords(): array
    {
        return [
            $this->property('LND-MAIN-001', 'MAIN', 'Main Campus Eastern Expansion Land', 'Land & Other Property', 'Land Parcel', 'Estates Office', 0.5461000, 34.0263000, ['parcel_name' => 'Main Campus Eastern Expansion Land', 'plot_block_number' => 'Busia Block 42 Plot 118', 'tenure_type' => 'Freehold', 'area_acres' => '46.8', 'current_use' => 'Reserved for academic expansion', 'survey_reference' => 'SURV-MAIN-2019-04', 'title_instrument_number' => 'FRV 1120 Folio 18', 'boundary_status' => 'Surveyed and monumented', 'managing_unit' => 'Estates Office']),
            $this->property('LND-NAG-001', 'NAG', 'Nagongera Campus Western Parcel', 'Land & Other Property', 'Land Parcel', 'Estates Office', 0.7692000, 34.0249000, ['parcel_name' => 'Nagongera Campus Western Parcel', 'plot_block_number' => 'Tororo Block 16 Plot 77', 'tenure_type' => 'Freehold', 'area_acres' => '31.5', 'current_use' => 'Sports field and future development', 'survey_reference' => 'SURV-NAG-2021-02', 'title_instrument_number' => 'FRV 908 Folio 11', 'boundary_status' => 'Surveyed', 'managing_unit' => 'Estates Office']),
            $this->property('LND-ARP-001', 'ARP', 'Arapai Research Farm Land', 'Land & Other Property', 'Land Parcel', 'Faculty of Agriculture', 1.7821000, 33.6238000, ['parcel_name' => 'Arapai Research Farm Land', 'plot_block_number' => 'Soroti Block 9 Plot 204', 'tenure_type' => 'Freehold', 'area_acres' => '128.4', 'current_use' => 'Crop and livestock research', 'survey_reference' => 'SURV-ARP-2020-08', 'title_instrument_number' => 'FRV 744 Folio 26', 'boundary_status' => 'Surveyed and fenced', 'managing_unit' => 'Faculty of Agriculture']),
            $this->property('LND-NAM-001', 'NAM', 'Namasagali Conservation Field', 'Land & Other Property', 'Land Parcel', 'Estates Office', 1.0140000, 32.9486000, ['parcel_name' => 'Namasagali Conservation Field', 'plot_block_number' => 'Kamuli Block 31 Plot 42', 'tenure_type' => 'Leasehold', 'area_acres' => '74.2', 'current_use' => 'Forestry teaching and conservation', 'survey_reference' => 'SURV-NAM-2018-12', 'title_instrument_number' => 'Lease 49/2018', 'boundary_status' => 'Partially fenced', 'managing_unit' => 'Estates Office']),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function commercialPropertyRecords(): array
    {
        return [
            $this->property('COM-MAIN-001', 'MAIN', 'Main Campus Staff Canteen', 'Commercial Property', 'Cafeteria', 'Commercial Services', 0.5447800, 34.0247200, ['property_unit_name' => 'Main Campus Staff Canteen', 'unit_reference' => 'MC-CAN-01', 'property_type' => 'Cafeteria', 'floor_area_m2' => '186', 'occupancy_status' => 'Vacant', 'monthly_rent' => '1200000', 'property_manager' => 'Commercial Services']),
            $this->property('COM-NAG-001', 'NAG', 'Nagongera Retail Unit 02', 'Commercial Property', 'Retail Unit', 'Commercial Services', 0.7704800, 34.0260200, ['property_unit_name' => 'Nagongera Retail Unit 02', 'unit_reference' => 'NAG-RET-02', 'property_type' => 'Retail unit', 'floor_area_m2' => '54', 'occupancy_status' => 'Vacant', 'monthly_rent' => '450000', 'property_manager' => 'Commercial Services']),
            $this->property('COM-MBL-001', 'MBL', 'Mbale Campus Pharmacy Kiosk', 'Commercial Property', 'Retail Unit', 'Commercial Services', 1.0803900, 34.1746500, ['property_unit_name' => 'Mbale Campus Pharmacy Kiosk', 'unit_reference' => 'MBL-KSK-01', 'property_type' => 'Kiosk', 'floor_area_m2' => '28', 'occupancy_status' => 'Vacant', 'monthly_rent' => '650000', 'property_manager' => 'Commercial Services']),
            $this->property('COM-PAL-001', 'PAL', 'Pallisa Business Incubation Office', 'Commercial Property', 'Office Space', 'Commercial Services', 1.1672100, 33.7104800, ['property_unit_name' => 'Pallisa Business Incubation Office', 'unit_reference' => 'PAL-OFF-03', 'property_type' => 'Office space', 'floor_area_m2' => '76', 'occupancy_status' => 'Vacant', 'monthly_rent' => '800000', 'property_manager' => 'Commercial Services']),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function agriculturalPropertyRecords(): array
    {
        return [
            $this->property('AGR-ARP-001', 'ARP', 'Arapai Dairy Demonstration Unit', 'Agricultural Property', 'Livestock Facility', 'Faculty of Agriculture', 1.7812500, 33.6264000, ['property_name' => 'Arapai Dairy Demonstration Unit', 'plot_facility_reference' => 'ARP-DAIRY-01', 'property_type' => 'Livestock facility', 'area_capacity' => '40 cattle', 'primary_enterprise' => 'Dairy production and training', 'current_use' => 'Active teaching unit', 'irrigation_water_source' => 'Borehole and rainwater harvesting', 'infrastructure_condition' => 'Good', 'managing_faculty_unit' => 'Faculty of Agriculture', 'property_custodian' => 'Farm Manager']),
            $this->property('AGR-ARP-002', 'ARP', 'Arapai Crop Research Plots', 'Agricultural Property', 'Research Field', 'Faculty of Agriculture', 1.7831000, 33.6247000, ['property_name' => 'Arapai Crop Research Plots', 'plot_facility_reference' => 'ARP-CROP-02', 'property_type' => 'Research field', 'area_capacity' => '22.5 acres', 'primary_enterprise' => 'Cereals and legumes trials', 'current_use' => 'Seasonal research trials', 'irrigation_water_source' => 'Rain-fed with supplementary irrigation', 'infrastructure_condition' => 'Good', 'managing_faculty_unit' => 'Faculty of Agriculture', 'property_custodian' => 'Crop Research Coordinator']),
            $this->property('AGR-NAM-001', 'NAM', 'Namasagali Forestry Nursery', 'Agricultural Property', 'Research Field', 'Estates Office', 1.0117000, 32.9511000, ['property_name' => 'Namasagali Forestry Nursery', 'plot_facility_reference' => 'NAM-NUR-01', 'property_type' => 'Tree nursery', 'area_capacity' => '60,000 seedlings', 'primary_enterprise' => 'Indigenous and commercial tree seedlings', 'current_use' => 'Active teaching nursery', 'irrigation_water_source' => 'Pumped river water', 'infrastructure_condition' => 'Fair', 'managing_faculty_unit' => 'Natural Resources', 'property_custodian' => 'Nursery Supervisor']),
            $this->property('AGR-MAIN-001', 'MAIN', 'Engineering Irrigation Demonstration Plot', 'Agricultural Property', 'Research Field', 'Faculty of Agriculture', 0.5460000, 34.0239000, ['property_name' => 'Engineering Irrigation Demonstration Plot', 'plot_facility_reference' => 'MAIN-IRR-01', 'property_type' => 'Demonstration plot', 'area_capacity' => '4.2 acres', 'primary_enterprise' => 'Irrigation engineering demonstrations', 'current_use' => 'Practical training', 'irrigation_water_source' => 'Solar-powered borehole', 'infrastructure_condition' => 'Good', 'managing_faculty_unit' => 'Faculty of Engineering and Technology', 'property_custodian' => 'Laboratory Technologist']),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function equipmentRecords(): array
    {
        return [
            $this->asset('AST-MAIN-001', 'MAIN', 'Standby Generator 250 kVA', 'Equipment & Machinery', 'Plant & Machinery', 'Facilities Office', 0.5450800, 34.0248100, 'FG Wilson', 'P250-5', 'FGW-P250-10482', 185000000, 'Davis & Shirtliff Uganda', ['power_rating' => '250 kVA', 'fuel_type' => 'Diesel', 'installation_year' => '2022']),
            $this->asset('AST-NAG-001', 'NAG', 'Chemistry Laboratory Fume Hood', 'Equipment & Machinery', 'Laboratory Equipment', 'Facilities Office', 0.7701600, 34.0262600, 'Esco', 'Frontier Acela', 'EFA-2021-8841', 28500000, 'Lab Equip Uganda', ['width' => '1.5 m', 'airflow_monitor' => 'Digital', 'installation_year' => '2021']),
            $this->asset('AST-ARP-001', 'ARP', 'Four-Wheel Tractor 85 HP', 'Equipment & Machinery', 'Plant & Machinery', 'Faculty of Agriculture', 1.7810200, 33.6249200, 'Massey Ferguson', 'MF 375', 'MF375-UG-22018', 148000000, 'Engineering Solutions Uganda', ['engine_power' => '85 HP', 'hours_run' => '1840', 'attachments' => 'Disc plough and trailer']),
            $this->asset('AST-NAM-001', 'NAM', 'Portable Water Quality Analyzer', 'Equipment & Machinery', 'Laboratory Equipment', 'Facilities Office', 1.0123600, 32.9501400, 'Hach', 'HQ40D', 'HQ40D-191104', 17600000, 'Aquatech Uganda', ['parameters' => 'pH, conductivity, dissolved oxygen', 'calibration_interval' => 'Quarterly']),
            $this->asset('AST-MBL-001', 'MBL', 'Clinical Skills Patient Simulator', 'Equipment & Machinery', 'Laboratory Equipment', 'Facilities Office', 1.0806800, 34.1750900, 'Laerdal', 'SimMan Essential', 'SME-UG-2024-008', 265000000, 'Medical Access Uganda', ['simulation_type' => 'Adult patient', 'location' => 'Clinical Skills Laboratory']),
            $this->asset('AST-PAL-001', 'PAL', 'Heavy Duty Photocopier', 'Equipment & Machinery', 'General Equipment', 'Facilities Office', 1.1676100, 33.7101200, 'Canon', 'imageRUNNER ADVANCE DX C5840i', 'CAN-C5840-77391', 31800000, 'Copy Cat Uganda', ['print_speed' => '40 ppm', 'colour' => 'Full colour', 'location' => 'Registry Office']),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function vehicleRecords(): array
    {
        return [
            $this->vehicle('VEH-MAIN-001', 'MAIN', 'Estates Double-Cab Pickup', 'Toyota', 'Hilux', 'UAX 418Q', 0.5449000, 34.0254000, 168000000, 2021),
            $this->vehicle('VEH-NAG-001', 'NAG', 'Campus Operations Van', 'Toyota', 'Hiace', 'UBH 206M', 0.7703300, 34.0264200, 142000000, 2020),
            $this->vehicle('VEH-ARP-001', 'ARP', 'Agricultural Field Pickup', 'Isuzu', 'D-Max', 'UBK 714R', 1.7804600, 33.6253600, 172000000, 2022),
            $this->vehicle('VEH-NAM-001', 'NAM', 'Natural Resources Field Vehicle', 'Toyota', 'Land Cruiser Prado', 'UBF 903C', 1.0126100, 32.9503700, 286000000, 2019),
            $this->vehicle('VEH-MBL-001', 'MBL', 'Health Sciences Staff Van', 'Nissan', 'Urvan', 'UBJ 332T', 1.0805100, 34.1753300, 156000000, 2021),
            $this->vehicle('VEH-PAL-001', 'PAL', 'Campus Administration Pickup', 'Ford', 'Ranger', 'UBN 118D', 1.1673800, 33.7103300, 194000000, 2023),
        ];
    }

    /** @return array<string, mixed> */
    private function building(string $reference, string $campusCode, string $name, string $buildingType, string $orgUnit, float $latitude, float $longitude, int $floors, int $floorArea, int $yearCompleted, string $occupancyStatus, string $primaryFunction): array
    {
        return $this->property($reference, $campusCode, $name, 'Buildings & Spaces', $buildingType, $orgUnit, $latitude, $longitude, [
            'building_name' => $name,
            'building_code' => $reference,
            'building_type' => $buildingType,
            'number_of_floors' => (string) $floors,
            'gross_floor_area_m2' => (string) $floorArea,
            'year_completed' => (string) $yearCompleted,
            'occupancy_status' => $occupancyStatus,
            'condition' => 'Good',
            'primary_function' => $primaryFunction,
            'facility_manager' => 'Campus Facilities Office',
        ]);
    }

    /** @param array<string, mixed> $specifications
     * @return array<string, mixed>
     */
    private function property(string $reference, string $campusCode, string $name, string $category, string $type, string $orgUnit, float $latitude, float $longitude, array $specifications): array
    {
        return [
            'reference' => $reference,
            'campus_code' => $campusCode,
            'name' => $name,
            'category' => $category,
            'type' => $type,
            'org_unit' => $orgUnit,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'specifications' => $specifications,
        ];
    }

    /** @param array<string, mixed> $specifications
     * @return array<string, mixed>
     */
    private function asset(string $reference, string $campusCode, string $name, string $category, string $type, string $orgUnit, float $latitude, float $longitude, string $make, string $model, string $serialNumber, int $purchaseCost, string $supplier, array $specifications): array
    {
        return [
            ...$this->property($reference, $campusCode, $name, $category, $type, $orgUnit, $latitude, $longitude, $specifications),
            'make' => $make,
            'model' => $model,
            'serial_number' => $serialNumber,
            'purchase_cost' => $purchaseCost,
            'supplier' => $supplier,
            'acquired_at' => '2022-07-01',
            'custodian' => $orgUnit,
        ];
    }

    /** @return array<string, mixed> */
    private function vehicle(string $reference, string $campusCode, string $name, string $make, string $model, string $registrationNumber, float $latitude, float $longitude, int $purchaseCost, int $year): array
    {
        return [
            ...$this->asset($reference, $campusCode, $name, 'Vehicles', 'Motor Vehicle', 'Transport Office', $latitude, $longitude, $make, $model, $registrationNumber, $purchaseCost, 'Toyota Uganda / Authorized Dealer', [
                'registration_number' => $registrationNumber,
                'year_of_manufacture' => (string) $year,
                'fuel_type' => 'Diesel',
                'service_status' => 'Serviceable',
            ]),
            'acquired_at' => "{$year}-07-01",
        ];
    }
}
