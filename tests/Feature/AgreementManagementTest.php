<?php

namespace Tests\Feature;

use App\Models\Agreement;
use App\Models\Campus;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AgreementManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_agreement_form_does_not_offer_archived_status_or_action(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('operations.agreements.create'));

        $response
            ->assertOk()
            ->assertDontSee('Archived')
            ->assertDontSee('Archive record');
    }

    public function test_save_as_draft_persists_an_incomplete_agreement_as_draft(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('operations.agreements.store'), [
            'intent' => 'draft',
            'agreement_title' => 'Partially prepared lease',
            'record_status' => 'Active',
        ]);

        $agreement = Agreement::query()->sole();

        $response
            ->assertRedirect(route('operations.agreements.edit', $agreement))
            ->assertSessionHas('status', "Draft {$agreement->reference} saved for later.");
        $this->assertSame(Agreement::STATUS_DRAFT, $agreement->status);
        $this->assertSame('Partially prepared lease', $agreement->title);
    }

    public function test_create_agreement_persists_the_selected_non_archived_status_and_details(): void
    {
        $user = User::factory()->create();
        $campus = Campus::factory()->create();

        $response = $this->actingAs($user)->post(route('operations.agreements.store'), [
            'intent' => 'save',
            'agreement_title' => 'Main Campus Bookshop Lease',
            'agreement_type' => 'Lease',
            'beneficiary_party' => 'Campus Bookshop Ltd',
            'asset_property' => 'Main Campus Bookshop Unit',
            'commencement_date' => '2026-01-01',
            'expiry_date' => '2026-12-31',
            'campus_id' => $campus->id,
            'record_status' => 'Awaiting Approval',
        ]);

        $agreement = Agreement::query()->sole();

        $response->assertRedirect(route('operations.agreements.edit', $agreement));
        $this->assertSame('Awaiting Approval', $agreement->status);
        $this->assertSame('Lease', $agreement->agreement_type);
        $this->assertSame('Campus Bookshop Ltd', $agreement->beneficiary_party);
        $this->assertSame($campus->id, $agreement->campus_id);
    }

    public function test_archived_status_is_rejected_and_not_persisted(): void
    {
        $user = User::factory()->create();
        $campus = Campus::factory()->create();

        $response = $this->actingAs($user)->from(route('operations.agreements.create'))->post(route('operations.agreements.store'), [
            'intent' => 'save',
            'agreement_title' => 'Invalid archived agreement',
            'agreement_type' => 'Lease',
            'beneficiary_party' => 'Test party',
            'asset_property' => 'Test property',
            'commencement_date' => '2026-01-01',
            'campus_id' => $campus->id,
            'record_status' => 'Archived',
        ]);

        $response
            ->assertRedirect(route('operations.agreements.create'))
            ->assertSessionHasErrors('record_status');
        $this->assertDatabaseMissing('agreements', ['title' => 'Invalid archived agreement']);
    }

    public function test_save_as_draft_changes_an_existing_agreement_back_to_draft(): void
    {
        $user = User::factory()->create();
        $agreement = Agreement::factory()->create(['status' => 'Active']);

        $response = $this->actingAs($user)->put(route('operations.agreements.update', $agreement), [
            'intent' => 'draft',
            'agreement_title' => $agreement->title,
            'record_status' => 'Active',
        ]);

        $response->assertRedirect(route('operations.agreements.edit', $agreement));
        $this->assertSame(Agreement::STATUS_DRAFT, $agreement->refresh()->status);
    }
}
