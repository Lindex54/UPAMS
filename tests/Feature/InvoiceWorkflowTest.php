<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Beneficiary;
use App\Models\Campus;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use App\Services\BillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InvoiceWorkflowTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function managingRoles(): array
    {
        return [
            'system administrator' => ['System Administrator'],
            'finance officer' => ['Finance Officer'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function nonManagingRoles(): array
    {
        return [
            'estates manager' => ['University Property / Estates Manager'],
            'university management' => ['University Management'],
            'campus property officer' => ['Campus Property Officer'],
        ];
    }

    #[DataProvider('managingRoles')]
    public function test_managing_roles_can_generate_invoices(string $role): void
    {
        $user = $this->userWithRole($role);

        $this->actingAs($user)->get(route('billing.create'))->assertOk();
        $this->actingAs($user)->get(route('billing.index'))->assertSee('Create invoice');

        $this->actingAs($user)->post(route('billing.store'), $this->invoicePayload())
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('invoices', ['description' => 'Monthly rent for Shop 4', 'created_by' => $user->id]);
    }

    #[DataProvider('nonManagingRoles')]
    public function test_other_roles_cannot_generate_or_manage_invoices(string $role): void
    {
        $user = $this->userWithRole($role);
        $invoice = Invoice::factory()->create();

        $this->actingAs($user)->get(route('billing.index'))->assertOk()->assertDontSee('Create invoice');
        $this->actingAs($user)->get(route('billing.show', $invoice))->assertOk()->assertDontSee('Update details')->assertDontSee('Cancel invoice');
        $this->actingAs($user)->get(route('billing.create'))->assertForbidden();
        $this->actingAs($user)->post(route('billing.store'), $this->invoicePayload())->assertForbidden();
        $this->actingAs($user)->get(route('billing.edit', $invoice))->assertForbidden();
        $this->actingAs($user)->put(route('billing.update', $invoice), ['description' => 'Changed'])->assertForbidden();
        $this->actingAs($user)->patch(route('billing.archive', $invoice), ['status' => 'Cancelled', 'reason' => 'Raised against the wrong tenant.'])->assertForbidden();

        $this->assertDatabaseCount('invoices', 1);
        $this->assertSame('Issued', $invoice->refresh()->status);
    }

    public function test_user_without_a_role_cannot_generate_invoices(): void
    {
        $this->actingAs(User::factory()->create())->post(route('billing.store'), $this->invoicePayload())->assertForbidden();
    }

    public function test_invoice_form_lists_only_available_property_and_asset_records_without_optional_labels(): void
    {
        $administrator = $this->userWithRole('System Administrator');
        $campus = Campus::factory()->create();
        $propertyCategory = AssetCategory::factory()->create(['name' => 'Buildings & Spaces']);
        $assetCategory = AssetCategory::factory()->create(['name' => 'Office Equipment']);
        Asset::factory()->create([
            'reference' => 'BLD-AVAILABLE',
            'name' => 'Available Administration Block',
            'campus_id' => $campus->id,
            'asset_category_id' => $propertyCategory->id,
            'status' => 'Active',
            'operational_status' => 'Operational',
        ]);
        Asset::factory()->create([
            'reference' => 'AST-AVAILABLE',
            'name' => 'Available Office Printer',
            'campus_id' => $campus->id,
            'asset_category_id' => $assetCategory->id,
            'status' => 'Active',
            'operational_status' => 'Operational',
        ]);
        Asset::factory()->create([
            'reference' => 'BLD-INACTIVE',
            'campus_id' => $campus->id,
            'asset_category_id' => $propertyCategory->id,
            'status' => 'Inactive',
            'operational_status' => 'Operational',
        ]);
        Asset::factory()->create([
            'reference' => 'AST-FAULTY',
            'campus_id' => $campus->id,
            'asset_category_id' => $assetCategory->id,
            'status' => 'Active',
            'operational_status' => 'Faulty',
        ]);

        $response = $this->actingAs($administrator)->get(route('billing.create'));

        $response->assertSee('BLD-AVAILABLE')
            ->assertSee('AST-AVAILABLE')
            ->assertDontSee('BLD-INACTIVE')
            ->assertDontSee('AST-FAULTY')
            ->assertDontSee('(optional)');
    }

    public function test_invoice_rejects_property_and_asset_references_that_are_not_available_at_the_selected_campus(): void
    {
        $administrator = $this->userWithRole('System Administrator');
        $selectedCampus = Campus::factory()->create();
        $otherCampus = Campus::factory()->create();
        $propertyCategory = AssetCategory::factory()->create(['name' => 'Buildings & Spaces']);
        $assetCategory = AssetCategory::factory()->create(['name' => 'Office Equipment']);
        $otherCampusProperty = Asset::factory()->create([
            'campus_id' => $otherCampus->id,
            'asset_category_id' => $propertyCategory->id,
            'status' => 'Active',
            'operational_status' => 'Operational',
        ]);
        $inactiveAsset = Asset::factory()->create([
            'campus_id' => $selectedCampus->id,
            'asset_category_id' => $assetCategory->id,
            'status' => 'Inactive',
            'operational_status' => 'Operational',
        ]);

        $response = $this->actingAs($administrator)->post(route('billing.store'), $this->invoicePayload([
            'campus_id' => $selectedCampus->id,
            'property_reference' => $otherCampusProperty->reference,
            'asset_reference' => $inactiveAsset->reference,
        ]));

        $response->assertSessionHasErrors(['property_reference', 'asset_reference']);
        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_draft_invoice_remains_fully_editable(): void
    {
        $officer = $this->userWithRole('Finance Officer');
        $invoice = Invoice::factory()->create(['status' => 'Draft']);

        $this->actingAs($officer)->put(route('billing.update', $invoice), $this->invoicePayload(['subtotal' => 250000, 'tax_amount' => 45000, 'status' => 'Draft']))
            ->assertSessionHasNoErrors();

        $this->assertSame('295000.00', $invoice->refresh()->total_amount);
        $this->assertSame('Draft', $invoice->status);
    }

    public function test_invoice_form_offers_clear_draft_and_issue_actions(): void
    {
        $administrator = $this->userWithRole('System Administrator');

        $this->actingAs($administrator)->get(route('billing.create'))
            ->assertSee('Save draft for later')
            ->assertSee('name="status" value="Draft"', false)
            ->assertSee('name="status" value="Issued"', false);
    }

    public function test_invoice_can_be_saved_as_a_draft_for_later(): void
    {
        $administrator = $this->userWithRole('System Administrator');

        $response = $this->actingAs($administrator)->post(route('billing.store'), $this->invoicePayload([
            'status' => 'Draft',
        ]));

        $invoice = Invoice::query()->sole();
        $response->assertRedirect(route('billing.show', $invoice))
            ->assertSessionHas('success', "Draft {$invoice->reference} saved for later.");
        $this->assertSame('Draft', $invoice->status);
        $this->assertMatchesRegularExpression('/^INV-\d{8}-[A-Z0-9]{6}$/', $invoice->reference);
    }

    public function test_saved_draft_can_be_issued_later_with_the_same_reference(): void
    {
        $administrator = $this->userWithRole('System Administrator');
        $invoice = Invoice::factory()->create(['status' => 'Draft']);
        $reference = $invoice->reference;

        $response = $this->actingAs($administrator)->put(route('billing.update', $invoice), $this->invoicePayload([
            'status' => 'Issued',
        ]));

        $response->assertRedirect(route('billing.show', $invoice))
            ->assertSessionHas('success', "Invoice {$reference} issued successfully.");
        $this->assertSame('Issued', $invoice->refresh()->status);
        $this->assertSame($reference, $invoice->reference);
    }

    public function test_printable_invoice_is_a_compact_receipt_with_reference_person_and_amount(): void
    {
        $administrator = $this->userWithRole('System Administrator');
        $beneficiary = Beneficiary::factory()->create([
            'full_name_organization' => 'Amina Nansubuga',
        ]);
        $invoice = Invoice::factory()->for($beneficiary)->create([
            'reference' => 'INV-20261210-ABC123',
            'description' => 'December office rent',
            'subtotal' => 250000,
            'tax_amount' => 0,
            'total_amount' => 250000,
        ]);

        $this->actingAs($administrator)->get(route('billing.print', $invoice))
            ->assertSee('INV-20261210-ABC123')
            ->assertSee('Amina Nansubuga')
            ->assertSee('December office rent')
            ->assertSee('UGX 250,000.00')
            ->assertSee('Print invoice')
            ->assertDontSee('Cancellation unavailable');
    }

    public function test_invoice_page_is_compact_and_exposes_reference_and_payment_action(): void
    {
        $administrator = $this->userWithRole('System Administrator');
        $invoice = Invoice::factory()->create(['reference' => 'INV-PRIMARY-001']);
        Invoice::factory()->create(['reference' => 'INV-SWITCH-002']);

        $this->actingAs($administrator)->get(route('billing.show', $invoice))
            ->assertSee('Invoice reference')
            ->assertSee('INV-PRIMARY-001')
            ->assertSee('INV-SWITCH-002')
            ->assertSee('Switch invoice')
            ->assertSee('Invoice details')
            ->assertSee('Record payment')
            ->assertSee(route('payments.create', ['invoice_id' => $invoice->id]), false)
            ->assertSee('<details', false);
    }

    public function test_issued_invoice_rejects_changes_to_financial_terms(): void
    {
        $officer = $this->userWithRole('Finance Officer');
        $invoice = Invoice::factory()->create(['subtotal' => 100000, 'total_amount' => 100000]);

        $this->actingAs($officer)->put(route('billing.update', $invoice), $this->invoicePayload(['subtotal' => 1000]))
            ->assertSessionHasErrors(['subtotal', 'beneficiary_id', 'campus_id', 'issue_date', 'due_date', 'status']);

        $this->assertSame('100000.00', $invoice->refresh()->total_amount);
    }

    public function test_issued_invoice_allows_descriptive_corrections_only(): void
    {
        $officer = $this->userWithRole('Finance Officer');
        $invoice = Invoice::factory()->create(['subtotal' => 100000, 'total_amount' => 100000]);
        $officer->update(['campus_id' => $invoice->campus_id]);
        $property = Asset::factory()->create([
            'reference' => 'COM-0214',
            'campus_id' => $invoice->campus_id,
            'asset_category_id' => AssetCategory::factory()->create(['name' => 'Commercial Property'])->id,
            'status' => 'Active',
            'operational_status' => 'Operational',
        ]);

        $this->actingAs($officer)->get(route('billing.edit', $invoice))->assertOk()->assertSee('financial terms are locked');

        $this->actingAs($officer)->put(route('billing.update', $invoice), [
            'description' => 'Rent for Shop 4, Main Campus (corrected wording)',
            'property_reference' => $property->reference,
        ])->assertSessionHasNoErrors();

        $invoice->refresh();
        $this->assertSame('Rent for Shop 4, Main Campus (corrected wording)', $invoice->description);
        $this->assertSame('COM-0214', $invoice->property_reference);
        $this->assertSame('100000.00', $invoice->total_amount);
    }

    public function test_billing_service_refuses_financial_changes_to_an_issued_invoice(): void
    {
        $invoice = Invoice::factory()->create();

        $this->expectException(ValidationException::class);

        app(BillingService::class)->saveInvoice(['description' => 'Changed', 'subtotal' => 1], $this->userWithRole('System Administrator'), $invoice);
    }

    public function test_unpaid_invoice_can_be_cancelled(): void
    {
        $officer = $this->userWithRole('Finance Officer');
        $invoice = Invoice::factory()->create();

        $this->actingAs($officer)->patch(route('billing.archive', $invoice), ['status' => 'Cancelled', 'reason' => 'Raised against the wrong tenant.'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Cancelled', $invoice->refresh()->status);
        $this->actingAs($officer)->get(route('billing.edit', $invoice))->assertForbidden();
    }

    public function test_invoice_with_payments_cannot_be_cancelled(): void
    {
        $administrator = $this->userWithRole('System Administrator');
        $invoice = Invoice::factory()->create();
        Payment::factory()->create(['invoice_id' => $invoice->id, 'amount' => 40000]);

        $this->actingAs($administrator)->get(route('billing.show', $invoice))->assertSee('Cancellation unavailable');

        $this->actingAs($administrator)->patch(route('billing.archive', $invoice), ['status' => 'Cancelled', 'reason' => 'Trying to void a paid invoice.'])
            ->assertSessionHasErrors('status');

        $this->assertNotSame('Cancelled', $invoice->refresh()->status);
    }

    public function test_invoice_can_be_cancelled_after_its_payments_are_reversed(): void
    {
        $administrator = $this->userWithRole('System Administrator');
        $invoice = Invoice::factory()->create();
        $payment = Payment::factory()->create(['invoice_id' => $invoice->id, 'amount' => 40000]);

        app(BillingService::class)->reversePayment($payment, 'Payment was posted to the wrong invoice.', $administrator);

        $this->actingAs($administrator)->patch(route('billing.archive', $invoice), ['status' => 'Cancelled', 'reason' => 'Invoice was raised in error.'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Cancelled', $invoice->refresh()->status);
    }

    public function test_only_fully_paid_invoices_can_be_archived(): void
    {
        $officer = $this->userWithRole('Finance Officer');
        $partiallyPaid = Invoice::factory()->create(['subtotal' => 100000, 'total_amount' => 100000]);
        Payment::factory()->create(['invoice_id' => $partiallyPaid->id, 'amount' => 40000]);
        $fullyPaid = Invoice::factory()->create(['subtotal' => 100000, 'total_amount' => 100000]);
        Payment::factory()->create(['invoice_id' => $fullyPaid->id, 'amount' => 100000]);

        $this->actingAs($officer)->patch(route('billing.archive', $partiallyPaid), ['status' => 'Archived', 'reason' => 'Trying to hide the open balance.'])
            ->assertSessionHasErrors('status');
        $this->actingAs($officer)->patch(route('billing.archive', $fullyPaid), ['status' => 'Archived', 'reason' => 'Settled in full, filing away.'])
            ->assertSessionHasNoErrors();

        $this->assertNotSame('Archived', $partiallyPaid->refresh()->status);
        $this->assertSame('Archived', $fullyPaid->refresh()->status);
    }

    public function test_payments_cannot_be_recorded_against_a_draft_invoice(): void
    {
        $invoice = Invoice::factory()->create(['status' => 'Draft']);

        $this->expectException(ValidationException::class);

        app(BillingService::class)->recordPayment(['invoice_id' => $invoice->id, 'paid_at' => now(), 'amount' => 1000, 'payment_method' => 'Cash'], $this->userWithRole('Finance Officer'));
    }

    private function userWithRole(string $role): User
    {
        return User::factory()->create(['role_id' => Role::factory()->create(['name' => $role])->id]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function invoicePayload(array $overrides = []): array
    {
        return $overrides + [
            'beneficiary_id' => Beneficiary::factory()->create()->id,
            'campus_id' => Campus::factory()->create()->id,
            'issue_date' => today()->toDateString(),
            'due_date' => today()->addDays(30)->toDateString(),
            'description' => 'Monthly rent for Shop 4',
            'subtotal' => 500000,
            'tax_amount' => 0,
            'status' => 'Issued',
        ];
    }
}
