<?php

namespace Tests\Feature;

use App\Models\Agreement;
use App\Models\Approval;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetType;
use App\Models\Campus;
use App\Models\Document;
use App\Models\Invoice;
use App\Models\MaintenanceRequest;
use App\Models\OrgUnit;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use App\Models\UtilityBilling;
use App\Models\UtilityMeter;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_every_role_dashboard_uses_the_shared_colored_metric_cards(): void
    {
        $campus = Campus::factory()->create();
        $user = User::factory()->create(['campus_id' => $campus->id]);

        foreach (['dashboard', 'estates.dashboard', 'management.dashboard', 'campus.dashboard', 'finance.dashboard'] as $routeName) {
            $this->actingAs($user)->get(route($routeName))
                ->assertSee('dark:bg-blue-950/80', escape: false)
                ->assertSee('dark:bg-red-950/75', escape: false);
        }
    }

    public function test_authenticated_user_sees_the_complete_dashboard_sidebar(): void
    {
        $user = User::factory()->make();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response
            ->assertOk()
            ->assertSee('System Administrator navigation')
            ->assertSee('images/busitema-logo.png', escape: false)
            ->assertSee([
                'Dashboard',
                'Asset Registry',
                'Land Management',
                'Buildings & Spaces',
                'Laboratories & Equipment',
                'Vehicles',
                'Commercial Property',
                'Agricultural Property',
                'Agreements & Allocations',
                'Tenants/Beneficiaries',
                'Inspections',
                'Maintenance',
                'Documents',
                'Billing & Invoices',
                'Payments',
                'Arrears',
                'Utilities',
                'Approvals',
                'Notifications',
                'Reports',
                'Audit Trail',
                'Users',
                'Roles & Permissions',
                'Campuses',
                'Organizational Units',
                'System Settings',
            ])
            ->assertSee('aria-current="page"', escape: false)
            ->assertSee('Collapse sidebar');
    }

    public function test_sidebar_navigation_groups_render_as_collapsible_dropdowns(): void
    {
        $user = User::factory()->make();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response
            ->assertSee('aria-controls="administrator-sidebar-group-0"', escape: false)
            ->assertSee(':aria-expanded="expanded"', escape: false)
            ->assertSee('x-show="expanded"', escape: false)
            ->assertSee(':class="expanded ? \'rotate-90\' : \'\'"', escape: false);
    }

    public function test_estates_dashboard_design_preview_displays_property_oversight_content(): void
    {
        $user = User::factory()->make();

        $response = $this->actingAs($user)->get(route('estates.dashboard'));

        $response
            ->assertOk()
            ->assertSee('University Property / Estates Manager navigation')
            ->assertSee([
                'Asset Registry',
                'Land Management',
                'Buildings & Spaces',
                'Laboratories & Equipment',
                'Vehicles',
                'Commercial Property',
                'Agricultural Property',
                'Agreements & Allocations',
                'Tenants/Beneficiaries',
                'Inspections',
                'Maintenance',
                'Documents',
                'Approvals',
                'Notifications',
                'Reports',
                'Audit History',
                'Maps/Location View',
                'Total Assets',
                'Total Campuses',
                'Available Land',
                'Occupied Spaces',
                'Assets Under Maintenance',
                'Active Agreements',
                'Expiring Agreements',
                'Poor/Critical Condition Assets',
                'Assets by Campus',
                'Assets by Category',
                'Land Utilization',
                'Occupancy Overview',
                'Maintenance Status',
                'Agreement Expiries',
                'Recent Activity',
                'Upcoming Expiries',
            ])
            ->assertDontSee([
                'Users',
                'Roles & Permissions',
                'System Settings',
                'System Health',
                'Failed Jobs',
            ]);
    }

    public function test_management_dashboard_design_preview_displays_executive_oversight_content(): void
    {
        $user = User::factory()->make();

        $response = $this->actingAs($user)->get(route('management.dashboard'));

        $response
            ->assertOk()
            ->assertSee('University Management navigation')
            ->assertSee([
                'Asset Overview',
                'Land Overview',
                'Buildings & Spaces',
                'Laboratories',
                'Vehicles',
                'Approvals',
                'Reports',
                'Maps',
                'Revenue & Collections',
                'Arrears Overview',
                'Maintenance Overview',
                'Asset Condition',
                'Agreement Expiries',
                'Total University Assets',
                'Land Utilization',
                'Occupancy Rate',
                'Revenue Collection',
                'Outstanding Arrears',
                'Assets in Poor/Critical Condition',
                'Expiring Agreements',
                'Pending Management Approvals',
                'Assets by Campus',
                'Asset Distribution',
                'Revenue vs Expected',
                'Maintenance Trends',
                'Asset Condition Trends',
                'Recent Approvals',
                'Key Institutional Alerts',
            ])
            ->assertDontSee([
                'Users',
                'Roles & Permissions',
                'System Settings',
                'Failed Jobs',
                'Tenants/Beneficiaries',
                'Documents',
            ]);
    }

    public function test_campus_dashboard_design_preview_displays_assigned_campus_operations(): void
    {
        $campus = Campus::factory()->create(['name' => 'Main Campus']);
        $user = User::factory()->create(['campus_id' => $campus->id]);

        $response = $this->actingAs($user)->get(route('campus.dashboard'));

        $response
            ->assertOk()
            ->assertSee('Campus Property Officer navigation')
            ->assertSee(route('campus.map'))
            ->assertSee([
                'Asset Registry',
                'Land Management',
                'Buildings & Spaces',
                'Commercial Property',
                'Agricultural Property',
                'Agreements & Allocations',
                'Tenants/Beneficiaries',
                'Inspections',
                'Maintenance',
                'Documents',
                'Notifications',
                'Reports',
                'Map/Location View',
                'Total Campus Assets',
                'Active Assets',
                'ICT Equipment',
                'Current Documents',
                'Assets Under Maintenance',
                'Expiring Agreements',
                'Open Maintenance Requests',
                'Poor/Critical Condition Assets',
                'Recent Campus Activity',
                'Maintenance Status',
                'Agreement Expiries',
                'Asset Condition',
                'Campus Registry',
                'Upcoming Document Expiries',
                'Register Asset',
                'Add Land Record',
                'Add Building/Space',
                'Create Inspection',
                'Create Maintenance Request',
                'Add Agreement/Allocation',
                'Upload Document',
            ])
            ->assertDontSee([
                'Users',
                'Roles & Permissions',
                'System Settings',
                'Revenue & Collections',
                'Arrears Overview',
                'Approvals',
            ]);
    }

    public function test_campus_dashboard_uses_only_the_authenticated_users_campus_records(): void
    {
        $mainCampus = Campus::factory()->create(['name' => 'Main Campus']);
        $otherCampus = Campus::factory()->create(['name' => 'Other Campus']);
        $orgUnit = OrgUnit::factory()->create();
        $category = AssetCategory::factory()->create();
        $type = AssetType::factory()->create(['asset_category_id' => $category->id]);
        $user = User::factory()->create(['campus_id' => $mainCampus->id, 'org_unit_id' => $orgUnit->id]);

        $mainAsset = Asset::factory()->create([
            'campus_id' => $mainCampus->id,
            'org_unit_id' => $orgUnit->id,
            'asset_category_id' => $category->id,
            'asset_type_id' => $type->id,
            'status' => 'Active',
            'condition' => 'Poor',
        ]);
        Asset::factory()->create([
            'campus_id' => $mainCampus->id,
            'org_unit_id' => $orgUnit->id,
            'asset_category_id' => $category->id,
            'asset_type_id' => $type->id,
            'status' => 'Under Maintenance',
            'condition' => 'Good',
        ]);
        Asset::factory()->count(3)->create([
            'campus_id' => $otherCampus->id,
            'org_unit_id' => $orgUnit->id,
            'asset_category_id' => $category->id,
            'asset_type_id' => $type->id,
        ]);

        MaintenanceRequest::factory()->create([
            'asset_id' => $mainAsset->id,
            'campus_id' => $mainCampus->id,
            'org_unit_id' => $orgUnit->id,
            'status' => 'Reported',
        ]);
        Agreement::factory()->create([
            'campus_id' => $mainCampus->id,
            'org_unit_id' => $orgUnit->id,
            'expires_at' => today()->addDays(20),
        ]);
        Agreement::factory()->create([
            'campus_id' => $otherCampus->id,
            'org_unit_id' => $orgUnit->id,
            'expires_at' => today()->addDays(20),
        ]);
        Document::factory()->create([
            'campus_id' => $mainCampus->id,
            'org_unit_id' => $orgUnit->id,
            'title' => 'Main Campus Safety Certificate',
            'expires_at' => today()->addDays(40),
        ]);
        Document::factory()->create([
            'campus_id' => $otherCampus->id,
            'org_unit_id' => $orgUnit->id,
            'title' => 'Other Campus Private Document',
            'expires_at' => today()->addDays(40),
        ]);

        $response = $this->actingAs($user)->get(route('campus.dashboard'));

        $response
            ->assertOk()
            ->assertViewHas('campus', fn (Campus $campus): bool => $campus->is($mainCampus))
            ->assertViewHas('metrics', fn (array $metrics): bool => $metrics['totalAssets'] === 2
                && $metrics['activeAssets'] === 1
                && $metrics['underMaintenance'] === 1
                && $metrics['poorCritical'] === 1
                && $metrics['openMaintenance'] === 1
                && $metrics['expiringAgreements'] === 1
                && $metrics['currentDocuments'] === 1)
            ->assertSee('Main Campus Safety Certificate')
            ->assertDontSee('Other Campus Private Document');
    }

    public function test_finance_dashboard_design_preview_displays_financial_operations(): void
    {
        $user = User::factory()->make();

        $response = $this->actingAs($user)->get(route('finance.dashboard'));

        $response
            ->assertOk()
            ->assertSee('Finance Officer navigation')
            ->assertSee([
                'Billing & Invoices',
                'Payments',
                'Arrears',
                'Utilities & Charges',
                'Tenants/Beneficiaries',
                'Agreements',
                'Financial Reports',
                'Notifications',
                'Expected Revenue',
                'Revenue Collected',
                'Outstanding Balance',
                'Overdue Invoices',
                'Total Arrears',
                'Utility Charges',
                'Recent Payments',
                'Revenue vs Expected',
                'Arrears Aging',
                'Collection Trends',
                'Financial Alerts',
                'Create Invoice',
                'Record Payment',
                'View Arrears',
                'Generate Report',
            ])
            ->assertDontSee([
                'Users',
                'Roles & Permissions',
                'System Settings',
                'Asset Registry',
                'Land Management',
                'Maintenance Overview',
            ]);
    }

    public function test_finance_dashboard_renders_live_campus_scoped_financial_data(): void
    {
        $this->travelTo('2026-12-13 10:00:00');
        $financeRole = Role::factory()->create(['name' => 'Finance Officer']);
        $campus = Campus::factory()->create(['name' => 'Busitema Campus']);
        $otherCampus = Campus::factory()->create(['name' => 'Other Campus']);
        $financeOfficer = User::factory()->create([
            'role_id' => $financeRole->id,
            'campus_id' => $campus->id,
        ]);

        $invoice = Invoice::factory()->create([
            'campus_id' => $campus->id,
            'issue_date' => today()->startOfMonth(),
            'due_date' => today()->subDay(),
            'description' => 'Campus shop December rent',
            'total_amount' => 1000000,
        ]);
        Payment::factory()->create([
            'invoice_id' => $invoice->id,
            'beneficiary_id' => $invoice->beneficiary_id,
            'campus_id' => $campus->id,
            'paid_at' => now(),
            'amount' => 400000,
        ]);
        Payment::factory()->create([
            'invoice_id' => $invoice->id,
            'beneficiary_id' => $invoice->beneficiary_id,
            'campus_id' => $campus->id,
            'paid_at' => now(),
            'amount' => 100000,
            'status' => Payment::STATUS_REVERSED,
        ]);

        $otherInvoice = Invoice::factory()->create([
            'campus_id' => $otherCampus->id,
            'issue_date' => today()->startOfMonth(),
            'due_date' => today()->subDay(),
            'total_amount' => 9000000,
        ]);
        Payment::factory()->create([
            'invoice_id' => $otherInvoice->id,
            'beneficiary_id' => $otherInvoice->beneficiary_id,
            'campus_id' => $otherCampus->id,
            'paid_at' => now(),
            'amount' => 3000000,
        ]);

        $meter = UtilityMeter::factory()->create(['campus_id' => $campus->id]);
        UtilityBilling::factory()->create([
            'utility_meter_id' => $meter->id,
            'utility_type_id' => $meter->utility_type_id,
            'campus_id' => $campus->id,
            'billing_period' => today()->startOfMonth(),
            'charge' => 75000,
            'is_abnormal' => true,
        ]);

        $response = $this->actingAs($financeOfficer)
            ->get(route('finance.dashboard', ['period' => 'month']));

        $response
            ->assertOk()
            ->assertViewHas('metrics', fn (array $metrics): bool => $metrics['expectedRevenue'] === 1000000.0
                && $metrics['collectedRevenue'] === 400000.0
                && $metrics['outstandingBalance'] === 600000.0
                && $metrics['overdueInvoices'] === 1
                && $metrics['totalArrears'] === 600000.0
                && $metrics['utilityCharges'] === 75000.0)
            ->assertSee('Campus shop December rent')
            ->assertSee('UGX 1,000,000.00')
            ->assertSee('UGX 400,000.00')
            ->assertDontSee('9,000,000.00')
            ->assertDontSee('3,000,000.00');
    }

    public function test_dashboard_renders_live_metrics_from_stored_records(): void
    {
        $this->travelTo('2026-09-09 10:00:00');
        $campus = Campus::factory()->create(['name' => 'Main Campus']);
        $unit = OrgUnit::factory()->create(['name' => 'Estates Office']);
        $category = AssetCategory::factory()->create(['name' => 'Equipment & Machinery']);
        $type = AssetType::factory()->create(['asset_category_id' => $category->id, 'name' => 'Generators']);
        $user = User::factory()->create(['campus_id' => $campus->id, 'org_unit_id' => $unit->id]);
        User::factory()->inactive()->create(['campus_id' => $campus->id, 'org_unit_id' => $unit->id]);

        $asset = Asset::factory()->create([
            'campus_id' => $campus->id,
            'org_unit_id' => $unit->id,
            'asset_category_id' => $category->id,
            'asset_type_id' => $type->id,
            'status' => 'Under Maintenance',
            'condition' => 'Critical',
            'next_service_at' => today()->addDays(5),
            'calibration_due_at' => today()->addDays(10),
        ]);
        Agreement::factory()->create(['campus_id' => $campus->id, 'org_unit_id' => $unit->id, 'status' => 'Active', 'expires_at' => today()->addDays(20)]);
        Approval::factory()->create(['campus_id' => $campus->id, 'status' => 'Pending']);
        Document::factory()->create(['campus_id' => $campus->id, 'org_unit_id' => $unit->id, 'expires_at' => today()->addDays(40)]);
        MaintenanceRequest::factory()->create(['asset_id' => $asset->id, 'campus_id' => $campus->id, 'org_unit_id' => $unit->id, 'priority' => 'High', 'status' => 'Repair']);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response
            ->assertOk()
            ->assertViewHas('metrics', fn (array $metrics): bool => $metrics['totalAssets'] === 1
                && $metrics['totalUsers'] === 2
                && $metrics['underMaintenance'] === 1
                && $metrics['poorCritical'] === 1
                && $metrics['activeAgreements'] === 1
                && $metrics['pendingApprovals'] === 1
                && $metrics['expiringDocuments'] === 1)
            ->assertSee('Live data')
            ->assertSee('Equipment &amp; Machinery', escape: false)
            ->assertSee('User created');
    }

    public function test_dashboard_filters_assets_by_campus_type_status_unit_and_date_range(): void
    {
        $this->travelTo('2026-09-09 10:00:00');
        $mainCampus = Campus::factory()->create(['name' => 'Main Campus']);
        $otherCampus = Campus::factory()->create(['name' => 'Arapai Campus']);
        $unit = OrgUnit::factory()->create(['name' => 'Facilities Office']);
        $category = AssetCategory::factory()->create(['name' => 'Vehicles']);
        $type = AssetType::factory()->create(['asset_category_id' => $category->id, 'name' => 'Motor Vehicles']);
        $user = User::factory()->create();

        Asset::factory()->create(['campus_id' => $mainCampus->id, 'org_unit_id' => $unit->id, 'asset_category_id' => $category->id, 'asset_type_id' => $type->id, 'condition' => 'Critical']);
        Asset::factory()->create(['campus_id' => $otherCampus->id, 'org_unit_id' => $unit->id, 'asset_category_id' => $category->id, 'asset_type_id' => $type->id, 'condition' => 'Critical']);
        Asset::factory()->create(['campus_id' => $mainCampus->id, 'org_unit_id' => $unit->id, 'asset_category_id' => $category->id, 'asset_type_id' => $type->id, 'condition' => 'Good']);
        Asset::factory()->create(['campus_id' => $mainCampus->id, 'org_unit_id' => $unit->id, 'asset_category_id' => $category->id, 'asset_type_id' => $type->id, 'condition' => 'Critical', 'created_at' => today()->subMonths(13)]);

        $response = $this->actingAs($user)->get(route('dashboard', [
            'campus_id' => $mainCampus->id,
            'asset_type_id' => $type->id,
            'status' => 'poor_critical',
            'org_unit_id' => $unit->id,
            'date_range' => 'last_12_months',
        ]));

        $response
            ->assertOk()
            ->assertViewHas('metrics', fn (array $metrics): bool => $metrics['totalAssets'] === 1 && $metrics['poorCritical'] === 1)
            ->assertSee('Main Campus')
            ->assertSee('Motor Vehicles')
            ->assertSee('Poor / Critical');
    }

    public function test_dashboard_rejects_invalid_filter_values(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->from(route('dashboard'))->get(route('dashboard', [
            'status' => 'invented-status',
            'date_range' => 'all-time-forever',
        ]));

        $response
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors(['status', 'date_range']);
    }
}
