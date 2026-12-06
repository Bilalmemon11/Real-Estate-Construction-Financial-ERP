<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Project;
use App\Models\Receivable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuildLedgerErpTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_page_renders_successfully(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('BuildLedger Pro');
        $response->assertSee('Overview Dashboard');
        $response->assertSee('globalProjectFilter');
    }

    public function test_dashboard_summary_aggregates_cash_bank_and_project_filters(): void
    {
        $p1 = Project::create([
            'name' => 'Al-Madina Heights',
            'location' => 'Rawalpindi',
            'estimated_budget' => 100000000,
            'status' => 'in_progress',
        ]);
        $p2 = Project::create([
            'name' => 'Royal Plaza',
            'location' => 'Lahore',
            'estimated_budget' => 50000000,
            'status' => 'planning',
        ]);

        Receivable::create([
            'project_id' => $p1->id,
            'payer_name' => 'Client A',
            'unit_reference' => 'Flat A-101',
            'category' => 'Down Payment',
            'payment_mode' => 'bank',
            'reference_no' => 'Meezan-123',
            'amount' => 2500000,
            'transaction_date' => '2026-10-01',
        ]);
        Receivable::create([
            'project_id' => $p1->id,
            'payer_name' => 'Client B',
            'category' => 'Booking Advance',
            'payment_mode' => 'cash',
            'amount' => 500000,
            'transaction_date' => '2026-10-05',
        ]);
        Receivable::create([
            'project_id' => $p2->id,
            'payer_name' => 'Investor C',
            'category' => 'Investor Capital',
            'payment_mode' => 'bank',
            'amount' => 4000000,
            'transaction_date' => '2026-10-10',
        ]);

        Expense::create([
            'project_id' => $p1->id,
            'vendor_name' => 'Amreli Steels',
            'category' => 'Cement & Steel',
            'payment_mode' => 'bank',
            'voucher_no' => 'VCH-01',
            'amount' => 1200000,
            'transaction_date' => '2026-10-06',
        ]);
        Expense::create([
            'project_id' => $p1->id,
            'vendor_name' => 'Site Labor',
            'category' => 'Labor & Contractors',
            'payment_mode' => 'cash',
            'voucher_no' => 'VCH-02',
            'amount' => 300000,
            'transaction_date' => '2026-10-08',
        ]);

        // Consolidated summary
        $res = $this->getJson('/api/dashboard-summary');
        $res->assertOk()
            ->assertJsonPath('receivables.cash_total', 500000)
            ->assertJsonPath('receivables.bank_total', 6500000)
            ->assertJsonPath('receivables.grand_total', 7000000)
            ->assertJsonPath('expenses.cash_total', 300000)
            ->assertJsonPath('expenses.bank_total', 1200000)
            ->assertJsonPath('expenses.grand_total', 1500000)
            ->assertJsonPath('balances.net_cash_balance', 200000)
            ->assertJsonPath('balances.net_bank_balance', 5300000)
            ->assertJsonPath('balances.net_liquidity', 5500000)
            ->assertJsonPath('projects.active_count', 2);

        // Filtered by project 1
        $resP1 = $this->getJson("/api/dashboard-summary?project_id={$p1->id}");
        $resP1->assertOk()
            ->assertJsonPath('receivables.grand_total', 3000000)
            ->assertJsonPath('expenses.grand_total', 1500000)
            ->assertJsonPath('balances.net_liquidity', 1500000);
    }

    public function test_projects_receivables_and_expenses_crud_and_cascade_delete(): void
    {
        // Create project
        $createProj = $this->postJson('/api/projects', [
            'name' => 'Gulshan Tower',
            'location' => 'Karachi',
            'estimated_budget' => 95000000,
            'start_date' => '2026-02-01',
            'status' => 'in_progress',
        ]);
        $createProj->assertCreated();
        $projectId = $createProj->json('data.id');

        // Create receivable
        $createRec = $this->postJson('/api/receivables', [
            'project_id' => $projectId,
            'payer_name' => 'Bilal Memon',
            'unit_reference' => 'Flat A-402',
            'category' => 'Booking Advance',
            'payment_mode' => 'cash',
            'reference_no' => 'RCPT-01',
            'amount' => 1250000,
            'transaction_date' => '2026-11-01',
        ]);
        $createRec->assertCreated();
        $recId = $createRec->json('data.id');

        // Validation check: amount <= 0 rejected
        $this->postJson('/api/receivables', [
            'project_id' => $projectId,
            'payer_name' => 'Invalid Amount',
            'category' => 'Booking Advance',
            'payment_mode' => 'cash',
            'amount' => 0,
            'transaction_date' => '2026-11-01',
        ])->assertStatus(422);

        // Create expense
        $createExp = $this->postJson('/api/expenses', [
            'project_id' => $projectId,
            'vendor_name' => 'Lucky Cement',
            'category' => 'Cement & Steel',
            'payment_mode' => 'bank',
            'voucher_no' => 'VCH-100',
            'amount' => 600000,
            'transaction_date' => '2026-11-02',
        ]);
        $createExp->assertCreated();
        $expId = $createExp->json('data.id');

        // Update receivable
        $this->putJson("/api/receivables/{$recId}", [
            'project_id' => $projectId,
            'payer_name' => 'Bilal Memon Updated',
            'unit_reference' => 'Flat A-402',
            'category' => 'Down Payment',
            'payment_mode' => 'bank',
            'reference_no' => 'HBL-999',
            'amount' => 1500000,
            'transaction_date' => '2026-11-01',
        ])->assertOk()->assertJsonPath('data.amount', 1500000);

        // CSV Exports
        $recCsv = $this->get("/export/csv?type=receivables&project_id={$projectId}");
        $recCsv->assertOk();
        $this->assertStringContainsString('text/csv', (string) $recCsv->headers->get('content-type'));
        $this->assertStringContainsString('Bilal Memon Updated', $recCsv->streamedContent());

        $expCsv = $this->get("/export/csv?type=expenses&project_id={$projectId}");
        $expCsv->assertOk();
        $this->assertStringContainsString('Lucky Cement', $expCsv->streamedContent());

        // Cascade delete check
        $this->deleteJson("/api/projects/{$projectId}")->assertOk();
        $this->assertDatabaseMissing('projects', ['id' => $projectId]);
        $this->assertDatabaseMissing('receivables', ['id' => $recId]);
        $this->assertDatabaseMissing('expenses', ['id' => $expId]);
    }
}
