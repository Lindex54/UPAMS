<?php

namespace Database\Seeders;

use App\Models\Beneficiary;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BeneficiarySeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $locationsByCampus = [
            1 => [51, 119, 712, 3569, 20738],
            2 => [51, 119, 712, 3569, 20738],
            3 => [37, 84, 463, 2226, 12896],
            4 => [77, 189, 1149, 5707, 35791],
            5 => [49, 111, 668, 3383, 19590],
            6 => [50, 113, 678, 3423, 19848],
        ];

        $records = [
            ['BEN-000001', 'Busitema Campus Bookshop Ltd', 'Commercial Tenant', 'Sarah Auma', '0700000101', 'bookshop@example.test', 1, 'Near the Main Campus administration block', 'Monthly', 'Finance and Estates'],
            ['BEN-000002', 'Daniel Okello', 'Staff Tenant', 'Daniel Okello', '0700000102', 'daniel.okello@example.test', 1, 'Main Campus staff housing', 'Monthly', 'Estates'],
            ['BEN-000003', 'Nagongera Stationery Centre', 'Commercial Tenant', 'Ruth Nabwire', '0700000103', 'nagongera.stationery@example.test', 2, 'Nagongera Campus trading area', 'Monthly', 'Finance and Estates'],
            ['BEN-000004', 'Arapai Agro Supplies', 'Commercial Tenant', 'Michael Etop', '0700000104', 'arapai.agro@example.test', 3, 'Opposite the Arapai Campus farm entrance', 'Quarterly', 'Finance and Estates'],
            ['BEN-000005', 'Namasagali Fresh Foods', 'Commercial Tenant', 'Florence Namukasa', '0700000105', 'namasagali.foods@example.test', 4, 'Namasagali Campus canteen block', 'Monthly', 'Finance and Estates'],
            ['BEN-000006', 'Mbale Student Services Cooperative', 'External Partner', 'Isaac Masaba', '0700000106', 'mbale.services@example.test', 5, 'Mbale Campus student centre', 'Quarterly', 'Student Affairs'],
            ['BEN-000007', 'Pallisa Farmers Association', 'External Partner', 'Agnes Akello', '0700000107', 'pallisa.farmers@example.test', 6, 'Pallisa Campus demonstration farm', 'Quarterly', 'Outreach and Estates'],
            ['BEN-000008', 'Busitema Student Guild Services', 'University Unit', 'Mercy Nambooze', '0700000108', 'guild.services@example.test', 1, 'Main Campus guild offices', 'Not Applicable', 'Student Affairs'],
        ];

        DB::transaction(function () use ($locationsByCampus, $records): void {
            foreach ($records as [$reference, $name, $category, $contact, $telephone, $email, $campusId, $address, $billingCycle, $responsibleUnit]) {
                [$districtId, $countyId, $subCountyId, $parishId, $villageId] = $locationsByCampus[$campusId];
                [$givenName, $surname] = array_pad(explode(' ', $contact, 2), 2, $contact);

                Beneficiary::query()->updateOrCreate(
                    ['reference' => $reference],
                    [
                        'full_name_organization' => $name,
                        'category' => $category,
                        'contact_person' => $contact,
                        'telephone' => $telephone,
                        'email' => $email,
                        'national_id_given_names' => $givenName,
                        'national_id_surname' => $surname,
                        'district_id' => $districtId,
                        'county_id' => $countyId,
                        'sub_county_id' => $subCountyId,
                        'parish_id' => $parishId,
                        'village_id' => $villageId,
                        'physical_address_landmark' => $address,
                        'billing_cycle' => $billingCycle,
                        'opening_balance' => 0,
                        'campus_id' => $campusId,
                        'record_status' => 'Active',
                        'responsible_unit' => $responsibleUnit,
                        'record_owner' => 'UPAMS System Administrator',
                        'created_by' => 1,
                        'updated_by' => 1,
                    ],
                );
            }
        });
    }
}
