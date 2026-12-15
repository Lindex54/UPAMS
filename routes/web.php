<?php

use App\Http\Controllers\AgreementController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\BeneficiaryController;
use App\Http\Controllers\BeneficiaryDocumentController;
use App\Http\Controllers\Campus\DashboardController as CampusDashboardController;
use App\Http\Controllers\CampusController;
use App\Http\Controllers\Core\PropertyRecordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Finance\ArrearsController;
use App\Http\Controllers\Finance\DashboardController as FinanceDashboardController;
use App\Http\Controllers\Finance\InvoiceController;
use App\Http\Controllers\Finance\PaymentController;
use App\Http\Controllers\Finance\UtilityController;
use App\Http\Controllers\GisMapController;
use App\Http\Controllers\Governance\ApprovalController;
use App\Http\Controllers\Governance\AuditTrailController;
use App\Http\Controllers\Governance\NotificationController;
use App\Http\Controllers\Governance\ReportController;
use App\Http\Controllers\Operations\AssetAllocationController;
use App\Http\Controllers\Operations\ReturnedAssetAllocationController;
use App\Http\Controllers\Technician\ActivityController as TechnicianActivityController;
use App\Http\Controllers\Technician\ComputerLabController as TechnicianComputerLabController;
use App\Http\Controllers\Technician\DashboardController as TechnicianDashboardController;
use App\Http\Controllers\Technician\EquipmentController as TechnicianEquipmentController;
use App\Http\Controllers\Technician\FaultController as TechnicianFaultController;
use App\Http\Controllers\Technician\WorkspaceController as TechnicianWorkspaceController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserPasswordSetupController;
use App\Http\Controllers\UserStatusController;
use App\Http\Middleware\EnsureSystemAdministrator;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\RestrictItTechnicianWorkspace;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/', [AuthenticatedSessionController::class, 'create'])->name('home');
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:5,1')->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::middleware([EnsureUserIsActive::class, RestrictItTechnicianWorkspace::class])->group(function (): void {
        Route::prefix('technician')->name('technician.')->group(function (): void {
            Route::get('/dashboard', TechnicianDashboardController::class)->name('dashboard');
            Route::resource('equipment', TechnicianEquipmentController::class)->parameters(['equipment' => 'asset'])->except('destroy');
            Route::resource('labs', TechnicianComputerLabController::class)->except('destroy');
            Route::resource('faults', TechnicianFaultController::class)->except('destroy');
            Route::get('/assignments', [TechnicianWorkspaceController::class, 'assignments'])->name('assignments.index');
            Route::post('/assignments', [TechnicianWorkspaceController::class, 'storeAssignment'])->name('assignments.store');
            Route::get('/maintenance', [TechnicianWorkspaceController::class, 'maintenance'])->name('maintenance.index');
            Route::get('/inspections', [TechnicianWorkspaceController::class, 'inspections'])->name('inspections.index');
            Route::post('/inspections', [TechnicianWorkspaceController::class, 'storeInspection'])->name('inspections.store');
            Route::get('/transfers', [TechnicianWorkspaceController::class, 'transfers'])->name('transfers.index');
            Route::post('/transfers', [TechnicianWorkspaceController::class, 'storeTransfer'])->name('transfers.store');
            Route::patch('/transfers/{transfer}', [TechnicianWorkspaceController::class, 'updateTransfer'])->name('transfers.update');
            Route::get('/documents/{document}/download', [TechnicianWorkspaceController::class, 'downloadDocument'])->name('documents.download');
            Route::get('/documents', [TechnicianWorkspaceController::class, 'documents'])->name('documents.index');
            Route::post('/documents', [TechnicianWorkspaceController::class, 'storeDocument'])->name('documents.store');
            Route::get('/reports/export', [TechnicianWorkspaceController::class, 'exportReport'])->name('reports.export');
            Route::get('/reports', [TechnicianWorkspaceController::class, 'reports'])->name('reports.index');
            Route::get('/activity/{type}/{record}', TechnicianActivityController::class)->whereIn('type', ['equipment', 'labs', 'faults', 'assignments', 'inspections', 'transfers', 'documents'])->whereNumber('record')->name('activity.show');
        });

        Route::middleware(EnsureSystemAdministrator::class)->group(function (): void {
            Route::post('/users/{user}/password-setup', [UserPasswordSetupController::class, 'store'])
                ->middleware('throttle:10,1')
                ->name('users.password-setup.store');
            Route::patch('/users/{user}/status', UserStatusController::class)->name('users.status.update');
            Route::resource('users', UserController::class)->only(['index', 'create', 'store', 'edit', 'update']);
            Route::resource('campuses', CampusController::class)->except(['destroy']);
        });
        Route::get('/gis-map', GisMapController::class)->name('gis.index');

        Route::get('/billing/export', [InvoiceController::class, 'export'])->name('billing.export');
        Route::get('/billing/{invoice}/print', [InvoiceController::class, 'printable'])->name('billing.print');
        Route::patch('/billing/{invoice}/archive', [InvoiceController::class, 'archive'])->name('billing.archive');
        Route::resource('billing', InvoiceController::class)->parameters(['billing' => 'invoice'])->except(['destroy']);

        Route::get('/payments/export', [PaymentController::class, 'export'])->name('payments.export');
        Route::get('/payments/{payment}/evidence', [PaymentController::class, 'evidence'])->name('payments.evidence');
        Route::patch('/payments/{payment}/reverse', [PaymentController::class, 'reverse'])->name('payments.reverse');
        Route::resource('payments', PaymentController::class)->only(['index', 'create', 'store', 'show']);

        Route::get('/arrears/export', [ArrearsController::class, 'export'])->name('arrears.export');
        Route::get('/arrears/{invoice}/statement', [ArrearsController::class, 'statement'])->name('arrears.statement');
        Route::get('/arrears', [ArrearsController::class, 'index'])->name('arrears.index');

        Route::get('/utilities/export', [UtilityController::class, 'export'])->name('utilities.export');
        Route::get('/utilities/meters/create', [UtilityController::class, 'createMeter'])->name('utilities.meters.create');
        Route::post('/utilities/meters', [UtilityController::class, 'storeMeter'])->name('utilities.meters.store');
        Route::post('/utilities/types', [UtilityController::class, 'storeType'])->name('utilities.types.store');
        Route::post('/utilities/readings', [UtilityController::class, 'storeReading'])->name('utilities.readings.store');
        Route::get('/utilities/{meter}', [UtilityController::class, 'show'])->name('utilities.show');
        Route::get('/utilities', [UtilityController::class, 'index'])->name('utilities.index');

        Route::get('/approvals/export', [ApprovalController::class, 'export'])->name('approvals.export');
        Route::patch('/approvals/{approval}/decision', [ApprovalController::class, 'decide'])->name('approvals.decide');
        Route::resource('approvals', ApprovalController::class)->only(['index', 'create', 'store', 'show']);

        Route::post('/notifications/templates', [NotificationController::class, 'storeTemplate'])->name('notifications.templates.store');
        Route::patch('/notifications/{notification}/resend', [NotificationController::class, 'resend'])->name('notifications.resend');
        Route::resource('notifications', NotificationController::class)->only(['index', 'create', 'store']);

        Route::get('/reports/{report}/export', [ReportController::class, 'export'])->name('reports.export');
        Route::get('/reports/{report}', [ReportController::class, 'show'])->name('reports.show');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

        Route::get('/audit-trail/export', [AuditTrailController::class, 'export'])->name('audit-trail.export');
        Route::get('/audit-trail/{auditLog}', [AuditTrailController::class, 'show'])->name('audit-trail.show');
        Route::get('/audit-trail', [AuditTrailController::class, 'index'])->name('audit-trail.index');

        Route::prefix('lendings')->name('operations.lendings.')->group(function (): void {
            Route::get('/', [AssetAllocationController::class, 'index'])->name('index');
            Route::get('/create', [AssetAllocationController::class, 'create'])->name('create');
            Route::post('/', [AssetAllocationController::class, 'store'])->name('store');
            Route::get('/{assetAllocation}/image', [AssetAllocationController::class, 'image'])->name('image');
            Route::patch('/{assetAllocation}/returned', ReturnedAssetAllocationController::class)->name('returned');
            Route::get('/{assetAllocation}', [AssetAllocationController::class, 'show'])->name('show');
        });

        $functionalPropertyModules = [
            'assets',
            'land',
            'buildings',
            'commercial-property',
            'agricultural-property',
        ];

        foreach ($functionalPropertyModules as $propertyModule) {
            Route::get("/{$propertyModule}", [PropertyRecordController::class, 'index'])->defaults('module', $propertyModule)->name("asset-management.{$propertyModule}.index");
            Route::get("/{$propertyModule}/create", [PropertyRecordController::class, 'create'])->defaults('module', $propertyModule)->name("asset-management.{$propertyModule}.create");
            Route::post("/{$propertyModule}", [PropertyRecordController::class, 'store'])->defaults('module', $propertyModule)->name("asset-management.{$propertyModule}.store");
            Route::get("/{$propertyModule}/{record}/edit", [PropertyRecordController::class, 'edit'])->defaults('module', $propertyModule)->name("asset-management.{$propertyModule}.edit");
            Route::put("/{$propertyModule}/{record}", [PropertyRecordController::class, 'update'])->defaults('module', $propertyModule)->name("asset-management.{$propertyModule}.update");
            Route::get("/{$propertyModule}/{record}", [PropertyRecordController::class, 'show'])->defaults('module', $propertyModule)->name("asset-management.{$propertyModule}.show");
        }

        foreach (['laboratories', 'vehicles'] as $assetManagementModule) {
            foreach (['index', 'create', 'edit', 'show'] as $page) {
                $suffix = match ($page) {
                    'index' => '',
                    'create' => '/create',
                    'edit' => '/{record}/edit',
                    'show' => '/{record}',
                };

                Route::view("/{$assetManagementModule}{$suffix}", 'asset-management.page', [
                    'module' => $assetManagementModule,
                    'page' => $page,
                ])->name("asset-management.{$assetManagementModule}.{$page}");
            }
        }

        $operationsModules = [
            'inspections',
            'maintenance',
            'documents',
        ];

        Route::get('/agreements', [AgreementController::class, 'index'])->name('operations.agreements.index');
        Route::get('/agreements/create', [AgreementController::class, 'create'])->name('operations.agreements.create');
        Route::post('/agreements', [AgreementController::class, 'store'])->name('operations.agreements.store');
        Route::get('/agreements/{record}/edit', [AgreementController::class, 'edit'])->name('operations.agreements.edit');
        Route::put('/agreements/{record}', [AgreementController::class, 'update'])->name('operations.agreements.update');
        Route::get('/agreements/{record}', [AgreementController::class, 'show'])->name('operations.agreements.show');

        Route::get('/beneficiaries', [BeneficiaryController::class, 'index'])->name('operations.beneficiaries.index');
        Route::get('/beneficiaries/create', [BeneficiaryController::class, 'create'])->name('operations.beneficiaries.create');
        Route::post('/beneficiaries', [BeneficiaryController::class, 'store'])->name('operations.beneficiaries.store');
        Route::get('/beneficiaries/{record}/edit', [BeneficiaryController::class, 'edit'])->name('operations.beneficiaries.edit');
        Route::put('/beneficiaries/{beneficiary}', [BeneficiaryController::class, 'update'])->name('operations.beneficiaries.update');
        Route::get('/beneficiaries/{beneficiary}/documents/{document}', [BeneficiaryDocumentController::class, 'show'])->scopeBindings()->name('operations.beneficiaries.documents.show');
        Route::get('/beneficiaries/{record}', [BeneficiaryController::class, 'show'])->name('operations.beneficiaries.show');

        // These local JSON endpoints read child options from the database as each parent is selected.
        Route::prefix('api/locations')->name('api.locations.')->group(function (): void {
            Route::get('/districts/{district}/counties', [LocationController::class, 'counties'])->name('counties');
            Route::get('/counties/{county}/sub-counties', [LocationController::class, 'subCounties'])->name('sub-counties');
            Route::get('/sub-counties/{subCounty}/parishes', [LocationController::class, 'parishes'])->name('parishes');
            Route::get('/parishes/{parish}/villages', [LocationController::class, 'villages'])->name('villages');
        });

        foreach ($operationsModules as $operationsModule) {
            Route::view("/{$operationsModule}", 'operations.page', [
                'module' => $operationsModule,
                'page' => 'index',
            ])->name("operations.{$operationsModule}.index");

            Route::view("/{$operationsModule}/create", 'operations.page', [
                'module' => $operationsModule,
                'page' => 'create',
            ])->name("operations.{$operationsModule}.create");

            Route::view("/{$operationsModule}/{record}/edit", 'operations.page', [
                'module' => $operationsModule,
                'page' => 'edit',
            ])->name("operations.{$operationsModule}.edit");

            Route::view("/{$operationsModule}/{record}", 'operations.page', [
                'module' => $operationsModule,
                'page' => 'show',
            ])->name("operations.{$operationsModule}.show");
        }

        Route::view('/agreements/{record}/approval', 'operations.page', [
            'module' => 'agreements',
            'page' => 'approval',
        ])->name('operations.agreements.approval');

        Route::view('/agreements/{record}/renewal', 'operations.page', [
            'module' => 'agreements',
            'page' => 'renewal',
        ])->name('operations.agreements.renewal');

        Route::view('/agreements/{record}/termination', 'operations.page', [
            'module' => 'agreements',
            'page' => 'termination',
        ])->name('operations.agreements.termination');

        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::view('/estates/dashboard', 'estates.dashboard')->name('estates.dashboard');
        Route::view('/management/dashboard', 'management.dashboard')->name('management.dashboard');
        Route::get('/campus/dashboard', CampusDashboardController::class)->name('campus.dashboard');
        Route::get('/campus/map', GisMapController::class)->name('campus.map');
        Route::get('/finance/dashboard', FinanceDashboardController::class)->name('finance.dashboard');
    });
});
