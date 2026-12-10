<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Campus;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AssetAllocationManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_create_form_provides_available_properties_for_campus_selection(): void
    {
        $role = Role::factory()->create(['name' => 'System Administrator']);
        $user = User::factory()->for($role)->create();
        $mainCampus = Campus::factory()->create(['name' => 'Main Campus']);
        $otherCampus = Campus::factory()->create(['name' => 'Arapai Campus']);
        Asset::factory()->for($mainCampus)->create(['name' => 'Main Campus Staff Canteen']);
        Asset::factory()->for($otherCampus)->create(['name' => 'Arapai Research Farm']);
        Asset::factory()->for($mainCampus)->create([
            'name' => 'Unavailable Main Campus Store',
            'operational_status' => 'Out of Service',
        ]);

        $response = $this->actingAs($user)->get(route('operations.lendings.create'));

        $assetOptions = $response->viewData('assetOptions');

        $response->assertOk()
            ->assertSee('Main Campus Staff Canteen')
            ->assertSee('Arapai Research Farm')
            ->assertDontSee('Unavailable Main Campus Store');
        $this->assertSame(
            ['Arapai Research Farm', 'Main Campus Staff Canteen'],
            $assetOptions->pluck('name')->sort()->values()->all(),
        );
    }
}
