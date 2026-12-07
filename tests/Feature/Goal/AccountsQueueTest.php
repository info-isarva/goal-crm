<?php

namespace Tests\Feature\Goal;

use App\Models\GoalAccountsItem;
use App\Models\GoalLoanCase;
use App\Models\GoalOrgUnit;
use App\Models\GoalPayout;
use App\Models\GoalPmsItem;
use App\Models\User;
use App\Services\Goal\GoalPayoutReceiptService;
use App\Services\Goal\Pd01Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountsQueueTest extends TestCase
{
    use RefreshDatabase;

    private function accountsUser(GoalOrgUnit $org, array $guards): User
    {
        return User::factory()->create([
            'crm_role_type' => 14,
            'goal_org_unit_id' => $org->id,
            'crm_page_right' => json_encode(array_values($guards)),
            'status' => 1,
        ]);
    }

    private function verifiedCase(User $actor, GoalOrgUnit $org, array $branchMis = []): array
    {
        $case = GoalLoanCase::factory()->sanctioned()->create([
            'goal_org_unit_id' => $org->id,
            'owner_id' => $actor->id,
            'sanction_amount' => 500000,
            'branch_mis' => $branchMis ?: null,
            'lender_name' => 'HDFC Bank',
        ]);
        $svc = app(Pd01Service::class);
        $pending = $svc->recordPending($case, [
            'amount' => 100000,
            'disbursed_on' => now()->toDateString(),
            'bank_reference' => 'REF-ACC-'.uniqid(),
        ], $actor);
        $svc->verify($pending, $actor);

        $item = GoalAccountsItem::query()->where('goal_loan_case_id', $case->id)->firstOrFail();
        $payout = GoalPayout::query()->where('goal_loan_case_id', $case->id)->firstOrFail();

        return compact('case', 'item', 'payout', 'svc');
    }

    public function test_expected_payout_prefers_branch_mis_amount(): void
    {
        $org = GoalOrgUnit::factory()->create();
        $actor = User::factory()->create(['goal_org_unit_id' => $org->id]);
        // Branch MIS recalculates payout_amount = disb × payout_pct/100 (100000 × 80% = 80000).
        $data = $this->verifiedCase($actor, $org, [
            'payout_pct' => 80,
        ]);

        $this->assertEquals(80000.0, (float) $data['payout']->expected_amount);
    }

    public function test_partial_receipts_append_and_compute_outstanding(): void
    {
        $org = GoalOrgUnit::factory()->create();
        $actor = $this->accountsUser($org, [
            'accounts_queue_guard', 'accounts_approve_guard', 'record_receipt_guard', 'payout_processing_guard',
        ]);
        $data = $this->verifiedCase($actor, $org, ['payout_pct' => 80]);
        $payout = $data['payout'];
        $item = $data['item'];
        $this->assertEquals(80000.0, (float) $payout->expected_amount);

        GoalPmsItem::query()->where('goal_disbursement_id', $payout->goal_disbursement_id)
            ->update(['status' => 'Verified', 'verified_at' => now()]);
        $item->update([
            'status' => 'Approved',
            'report_number' => 'RPT-80',
            'approved_at' => now(),
            'approved_by' => $actor->id,
        ]);
        $data['svc']->refreshPayoutEligibility($data['case']->fresh());
        $payout = $payout->fresh();
        $this->assertSame('Eligible', $payout->status);

        $receipts = app(GoalPayoutReceiptService::class);
        $receipts->record($payout, [
            'amount' => 25000,
            'received_on' => now()->toDateString(),
            'reference' => 'R1',
            'difference_reason' => 'Partial first tranche',
        ], $actor);
        $receipts->record($payout->fresh(), [
            'amount' => 15000,
            'received_on' => now()->toDateString(),
            'reference' => 'R2',
            'difference_reason' => 'Partial second tranche',
        ], $actor);

        $payout = $payout->fresh(['receipts', 'adjustments']);
        $this->assertSame(2, $payout->receipts()->count());
        $this->assertEquals(40000.0, (float) $payout->received_amount);
        $this->assertEquals(40000.0, $payout->outstandingAmount());
        $this->assertSame('Processing', $payout->status);
    }

    public function test_approve_requires_accounts_approve_guard(): void
    {
        $org = GoalOrgUnit::factory()->create();
        $user = $this->accountsUser($org, ['accounts_queue_guard', 'record_receipt_guard']);
        $data = $this->verifiedCase($user, $org);
        $item = $data['item'];
        $item->update(['report_number' => 'RPT-X', 'status' => 'Report Entered']);

        $this->actingAs($user)
            ->post(route('goal.accounts.approve', $item))
            ->assertForbidden();
    }

    public function test_approve_with_guard_unlocks_eligibility_with_pms(): void
    {
        $org = GoalOrgUnit::factory()->create();
        $user = $this->accountsUser($org, [
            'accounts_queue_guard', 'accounts_approve_guard', 'record_receipt_guard', 'edit_case_workspace_guard',
        ]);
        $data = $this->verifiedCase($user, $org, ['payout_pct' => 5]);
        $item = $data['item'];
        $payout = $data['payout'];

        GoalPmsItem::query()->where('goal_disbursement_id', $payout->goal_disbursement_id)
            ->update(['status' => 'Verified', 'verified_at' => now()]);
        $item->update([
            'report_number' => 'RPT-OK',
            'status' => 'Report Entered',
            'payin_status' => 'Completed',
            'payout_request_status' => 'Requested',
            'payout_requested_at' => now(),
            'payout_requested_by' => $user->id,
        ]);

        $this->actingAs($user)
            ->post(route('goal.accounts.payout-release', $item), [
                'confirm' => '1',
                'release_note' => 'OK to pay branch',
            ])
            ->assertRedirect();

        $this->assertSame('Approved', $item->fresh()->status);
        $this->assertSame('Released', $item->fresh()->payout_request_status);
        $this->assertSame('Eligible', $payout->fresh()->status);
    }

    public function test_queue_ajax_partial_returns_html(): void
    {
        $org = GoalOrgUnit::factory()->create();
        $user = $this->accountsUser($org, ['accounts_queue_guard', 'accounts_approve_guard']);
        $this->verifiedCase($user, $org);

        $this->actingAs($user)
            ->get(route('goal.accounts.index', ['partial' => 1]), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertOk()
            ->assertSee('Accounts Queue', false);
    }

    public function test_bank_invoice_dual_writes_report_and_sets_received(): void
    {
        $org = GoalOrgUnit::factory()->create();
        $user = $this->accountsUser($org, ['accounts_queue_guard', 'record_receipt_guard']);
        $data = $this->verifiedCase($user, $org, ['payin_pct' => 2.5, 'payin_amt' => 2500]);
        $item = $data['item'];

        $file = \Illuminate\Http\UploadedFile::fake()->create('bank-invoice.pdf', 120, 'application/pdf');

        $this->actingAs($user)
            ->post(route('goal.accounts.bank-invoice', $item), [
                'bank_invoice_number' => 'BI-1001',
                'bank_invoice_date' => now()->toDateString(),
                'loan_amount' => 80000,
                'payin_pct' => 2.5,
                'gst_pct' => 18,
                'mode' => 'continue',
                'bank_invoice' => $file,
            ])
            ->assertRedirect();

        $item = $item->fresh();
        $this->assertEquals(80000, (float) $item->bank_loan_amount);
        $taxable = round(80000 * 0.025, 2);
        $gst = round($taxable * 0.18, 2);
        $this->assertSame('Received', $item->bank_invoice_status);
        $this->assertSame('BI-1001', $item->bank_invoice_number);
        $this->assertSame('BI-1001', $item->report_number);
        $this->assertSame('Report Entered', $item->status);
        $this->assertEquals($taxable, (float) $item->invoice_taxable_amount);
        $this->assertEquals($gst, (float) $item->gst_amount);
        $this->assertEquals(round($taxable + $gst, 2), (float) $item->invoice_total_amount);
        $this->assertNotNull($item->bank_invoice_path);
    }

    public function test_bank_invoice_can_continue_without_file(): void
    {
        $org = GoalOrgUnit::factory()->create();
        $user = $this->accountsUser($org, ['accounts_queue_guard', 'record_receipt_guard']);
        $data = $this->verifiedCase($user, $org);
        $item = $data['item'];

        $this->actingAs($user)
            ->post(route('goal.accounts.bank-invoice', $item), [
                'bank_invoice_number' => 'BI-NOFILE',
                'bank_invoice_date' => now()->toDateString(),
                'loan_amount' => 50000,
                'payin_pct' => 0.3,
                'gst_pct' => 18,
                'mode' => 'continue',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $item = $item->fresh();
        $this->assertSame('Received', $item->bank_invoice_status);
        $this->assertSame('BI-NOFILE', $item->bank_invoice_number);
        $this->assertNull($item->bank_invoice_path);
    }

    public function test_company_invoice_prepare_and_payin_partial_to_completed(): void
    {
        $org = GoalOrgUnit::factory()->create();
        $user = $this->accountsUser($org, ['accounts_queue_guard', 'record_receipt_guard']);
        $data = $this->verifiedCase($user, $org);
        $item = $data['item'];

        $file = \Illuminate\Http\UploadedFile::fake()->create('bank-invoice.pdf', 80, 'application/pdf');
        $this->actingAs($user)->post(route('goal.accounts.bank-invoice', $item), [
            'bank_invoice_number' => 'BI-2002',
            'bank_invoice_date' => now()->toDateString(),
            'loan_amount' => (float) ($item->loanCase?->loan_amount ?: $item->disbursement?->amount ?: 100000),
            'payin_pct' => 1,
            'gst_pct' => 0,
            'mode' => 'continue',
            'bank_invoice' => $file,
        ])->assertRedirect();

        $item = $item->fresh();
        $expectedTotal = (float) $item->invoice_total_amount;
        $this->assertGreaterThan(0, $expectedTotal);

        $this->actingAs($user)
            ->post(route('goal.accounts.company-invoice.prepare', $item), [
                'company_invoice_number' => 'GLC/INV/2026/0001',
                'company_invoice_date' => now()->toDateString(),
                'remarks' => 'Test company invoice',
                'mode' => 'prepare',
            ])
            ->assertRedirect();

        $item = $item->fresh();
        $this->assertSame('Prepared', $item->company_invoice_status);
        $this->assertSame('GLC/INV/2026/0001', $item->company_invoice_number);
        $this->assertNotNull($item->company_invoice_path);

        // Simulate sent (mail may be unavailable in tests)
        $item->update([
            'company_invoice_status' => 'Sent',
            'company_invoice_delivery_status' => 'Sent',
            'company_invoice_sent_at' => now(),
            'company_invoice_to' => 'banker@example.com',
        ]);

        $partial = round($expectedTotal / 2, 2);
        $remainder = round($expectedTotal - $partial, 2);

        $this->actingAs($user)
            ->post(route('goal.accounts.payin-receipts.store', $item), [
                'amount' => $partial,
                'received_on' => now()->toDateString(),
                'reference' => 'PAYIN-1',
                'payment_mode' => 'NEFT',
                'mark_completed' => 0,
            ])
            ->assertRedirect();

        $this->assertSame('Partial', $item->fresh()->payin_status);

        $this->actingAs($user)
            ->post(route('goal.accounts.payin-receipts.store', $item), [
                'amount' => $remainder,
                'received_on' => now()->toDateString(),
                'reference' => 'PAYIN-2',
                'payment_mode' => 'NEFT',
                'mark_completed' => 1,
            ])
            ->assertRedirect();

        $this->assertSame('Completed', $item->fresh()->payin_status);
        $this->assertSame(2, $item->payinReceipts()->count());
    }

    public function test_show_workspace_renders_four_steps(): void
    {
        $org = GoalOrgUnit::factory()->create();
        $user = $this->accountsUser($org, ['accounts_queue_guard', 'accounts_approve_guard', 'record_receipt_guard']);
        $data = $this->verifiedCase($user, $org);

        $this->actingAs($user)
            ->get(route('goal.accounts.show', $data['item']))
            ->assertOk()
            ->assertSee('Enter Bank Invoice Details', false)
            ->assertSee('Prepare Company Invoice', false)
            ->assertSee('Record Pay-in (Bank Payment)', false)
            ->assertSee('Process Payout', false);
    }
}
