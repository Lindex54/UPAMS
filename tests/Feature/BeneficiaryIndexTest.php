<?php

namespace Tests\Feature;

use App\Models\Beneficiary;
use App\Models\Campus;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class BeneficiaryIndexTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_index_renders_real_beneficiary_records_and_summary(): void
    {
        $user = $this->user('System Administrator');
        $campus = Campus::factory()->create(['name' => 'Main Campus']);
        Beneficiary::factory()->for($campus)->create([
            'full_name_organization' => 'Live Active Beneficiary',
            'category' => 'Commercial Tenant',
            'record_status' => 'Active',
        ]);
        Beneficiary::factory()->for($campus)->create([
            'full_name_organization' => 'Live Arrears Beneficiary',
            'category' => 'Staff Tenant',
            'record_status' => 'In Arrears',
        ]);
        Beneficiary::factory()->for($campus)->create([
            'full_name_organization' => 'Live Pending Beneficiary',
            'category' => 'External Partner',
            'record_status' => 'Pending Verification',
        ]);

        $response = $this->actingAs($user)->get(route('operations.beneficiaries.index'));

        $response
            ->assertOk()
            ->assertSee('Live Active Beneficiary')
            ->assertSee('Live Arrears Beneficiary')
            ->assertSee('Live Pending Beneficiary')
            ->assertDontSee('Placeholder register');
        $this->assertSame([
            ['Profiles', '3', 'All tenant and beneficiary records'],
            ['Active', '1', 'Current beneficiary profiles'],
            ['In Arrears', '1', 'Require financial follow-up'],
            ['Pending Verification', '1', 'Identity or document checks'],
        ], $response->viewData('liveSummary'));
    }

    public function test_index_filters_beneficiaries_by_search_campus_category_and_status(): void
    {
        $user = $this->user('System Administrator');
        $selectedCampus = Campus::factory()->create(['name' => 'Selected Campus']);
        $otherCampus = Campus::factory()->create(['name' => 'Other Campus']);
        Beneficiary::factory()->for($selectedCampus)->create([
            'full_name_organization' => 'Matching Bookshop Tenant',
            'category' => 'Commercial Tenant',
            'record_status' => 'Active',
        ]);
        Beneficiary::factory()->for($selectedCampus)->create([
            'full_name_organization' => 'Wrong Status Bookshop Tenant',
            'category' => 'Commercial Tenant',
            'record_status' => 'Archived',
        ]);
        Beneficiary::factory()->for($otherCampus)->create([
            'full_name_organization' => 'Other Campus Bookshop Tenant',
            'category' => 'Commercial Tenant',
            'record_status' => 'Active',
        ]);

        $response = $this->actingAs($user)->get(route('operations.beneficiaries.index', [
            'search' => 'Bookshop',
            'campus_id' => $selectedCampus->id,
            'category' => 'Commercial Tenant',
            'status' => 'Active',
        ]));

        $response
            ->assertOk()
            ->assertSee('Matching Bookshop Tenant')
            ->assertDontSee('Wrong Status Bookshop Tenant')
            ->assertDontSee('Other Campus Bookshop Tenant');
    }

    public function test_show_page_renders_the_selected_beneficiary_data(): void
    {
        $user = $this->user('System Administrator');
        $beneficiary = Beneficiary::factory()->create([
            'reference' => 'BEN-LIVE-001',
            'full_name_organization' => 'Dynamic Beneficiary Profile',
            'contact_person' => 'Alice Contact',
            'current_property_allocation' => 'Main Campus Shop 04',
            'record_status' => 'Active',
        ]);

        $response = $this->actingAs($user)->get(route('operations.beneficiaries.show', [
            'record' => $beneficiary->reference,
        ]));

        $response
            ->assertOk()
            ->assertSee('Dynamic Beneficiary Profile')
            ->assertSee('Alice Contact')
            ->assertSee('Main Campus Shop 04')
            ->assertDontSee('Illustrative financial ledger');
    }

    private function user(string $roleName): User
    {
        $role = Role::factory()->create(['name' => $roleName]);

        return User::factory()->for($role)->create();
    }
}
