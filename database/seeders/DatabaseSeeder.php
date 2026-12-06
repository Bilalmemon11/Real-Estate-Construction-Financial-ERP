<?php

namespace Database\Seeders;

use App\Models\Expense;
use App\Models\Project;
use App\Models\Receivable;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Clear existing data cleanly so seeding is repeatable
        Receivable::query()->delete();
        Expense::query()->delete();
        Project::query()->delete();

        $alMadina = Project::create([
            'name' => 'Al-Madina Heights',
            'location' => 'Bahria Town Phase 7, Rawalpindi',
            'estimated_budget' => 185000000.00,
            'start_date' => '2025-03-15',
            'status' => 'in_progress',
        ]);

        $gulshan = Project::create([
            'name' => 'Gulshan Villas Phase II',
            'location' => 'Scheme 33, Karachi',
            'estimated_budget' => 120000000.00,
            'start_date' => '2024-09-01',
            'status' => 'finishing',
        ]);

        $royalPlaza = Project::create([
            'name' => 'Royal Plaza',
            'location' => 'Gulberg III, Lahore',
            'estimated_budget' => 240000000.00,
            'start_date' => '2026-01-10',
            'status' => 'planning',
        ]);

        // Realistic PKR Receivables across Cash & Bank modes
        $receivables = [
            // Al-Madina Heights
            [
                'project_id' => $alMadina->id,
                'payer_name' => 'Tariq Mahmood',
                'unit_reference' => 'Flat A-402',
                'category' => 'Down Payment',
                'payment_mode' => 'bank',
                'reference_no' => 'Meezan Bank - CHQ-884210',
                'amount' => 4500000.00,
                'transaction_date' => '2026-08-14',
                'notes' => '25% down payment cleared via Meezan Bank cross-cheque',
            ],
            [
                'project_id' => $alMadina->id,
                'payer_name' => 'Sadia Kamran',
                'unit_reference' => 'Flat B-205',
                'category' => 'Booking Advance',
                'payment_mode' => 'cash',
                'reference_no' => 'RCPT-AMH-101',
                'amount' => 1250000.00,
                'transaction_date' => '2026-09-03',
                'notes' => 'Token and booking confirmation received at site office',
            ],
            [
                'project_id' => $alMadina->id,
                'payer_name' => 'Imran Siddiqui',
                'unit_reference' => 'Shop #04 (GF)',
                'category' => 'Monthly/Quarterly Installment',
                'payment_mode' => 'bank',
                'reference_no' => 'HBL Raast - RST992145',
                'amount' => 1850000.00,
                'transaction_date' => '2026-10-12',
                'notes' => 'Q3 commercial shop installment',
            ],
            [
                'project_id' => $alMadina->id,
                'payer_name' => 'Zainab Enterprises (Investor)',
                'unit_reference' => '5th Floor Wing A',
                'category' => 'Investor Capital',
                'payment_mode' => 'bank',
                'reference_no' => 'UBL IBFT - 44109822',
                'amount' => 12000000.00,
                'transaction_date' => '2026-10-28',
                'notes' => 'Tranche-2 equity injection for grey structure slab',
            ],
            [
                'project_id' => $alMadina->id,
                'payer_name' => 'Farhan Qureshi',
                'unit_reference' => 'Flat C-301',
                'category' => 'Monthly/Quarterly Installment',
                'payment_mode' => 'cash',
                'reference_no' => 'RCPT-AMH-119',
                'amount' => 650000.00,
                'transaction_date' => '2026-11-18',
                'notes' => 'Monthly installment paid in cash',
            ],

            // Gulshan Villas Phase II
            [
                'project_id' => $gulshan->id,
                'payer_name' => 'Dr. Salman Raza',
                'unit_reference' => 'Villa 14-B',
                'category' => 'Possession Payment',
                'payment_mode' => 'bank',
                'reference_no' => 'Meezan Bank - PO-552104',
                'amount' => 6800000.00,
                'transaction_date' => '2026-09-19',
                'notes' => 'Final possession pay order before key handover',
            ],
            [
                'project_id' => $gulshan->id,
                'payer_name' => 'Amina & Bilal Sheikh',
                'unit_reference' => 'Villa 07-A',
                'category' => 'Monthly/Quarterly Installment',
                'payment_mode' => 'bank',
                'reference_no' => 'MCB Online - TXN773019',
                'amount' => 2400000.00,
                'transaction_date' => '2026-10-08',
                'notes' => 'Finishing stage milestone installment',
            ],
            [
                'project_id' => $gulshan->id,
                'payer_name' => 'Waseem Akhtar',
                'unit_reference' => 'Plot 22-C',
                'category' => 'Plot/Flat Transfer Fee',
                'payment_mode' => 'cash',
                'reference_no' => 'RCPT-GVP-204',
                'amount' => 450000.00,
                'transaction_date' => '2026-11-04',
                'notes' => 'Transfer & NDC documentation charges',
            ],
            [
                'project_id' => $gulshan->id,
                'payer_name' => 'Nadia Hussain',
                'unit_reference' => 'Villa 19-D',
                'category' => 'Possession Payment',
                'payment_mode' => 'cash',
                'reference_no' => 'RCPT-GVP-211',
                'amount' => 1500000.00,
                'transaction_date' => '2026-11-26',
                'notes' => 'Partial possession balance received in cash',
            ],

            // Royal Plaza
            [
                'project_id' => $royalPlaza->id,
                'payer_name' => 'Crescent Capital Syndicate',
                'unit_reference' => 'Anchor Floor Share',
                'category' => 'Investor Capital',
                'payment_mode' => 'bank',
                'reference_no' => 'HBL RTGS - 99018432',
                'amount' => 15000000.00,
                'transaction_date' => '2026-09-25',
                'notes' => 'Seed development capital for excavation & approvals',
            ],
            [
                'project_id' => $royalPlaza->id,
                'payer_name' => 'Usman Ghani Traders',
                'unit_reference' => 'Showroom #01',
                'category' => 'Booking Advance',
                'payment_mode' => 'bank',
                'reference_no' => 'Bank Alfalah - CHQ-331902',
                'amount' => 3500000.00,
                'transaction_date' => '2026-10-17',
                'notes' => 'Pre-launch corner showroom booking',
            ],
            [
                'project_id' => $royalPlaza->id,
                'payer_name' => 'Kamran Ashraf',
                'unit_reference' => 'Office Suite 302',
                'category' => 'Booking Advance',
                'payment_mode' => 'cash',
                'reference_no' => 'RCPT-RPL-015',
                'amount' => 950000.00,
                'transaction_date' => '2026-11-29',
                'notes' => 'Pre-launch token deposit',
            ],
        ];

        foreach ($receivables as $entry) {
            Receivable::create($entry);
        }

        // Realistic PKR Construction Expenses across Cash & Bank modes
        $expenses = [
            // Al-Madina Heights
            [
                'project_id' => $alMadina->id,
                'vendor_name' => 'Amreli Steels & Bestway Depot',
                'category' => 'Cement & Steel',
                'payment_mode' => 'bank',
                'voucher_no' => 'VCH-AMH-501',
                'amount' => 6400000.00,
                'transaction_date' => '2026-08-22',
                'notes' => '18 tons Grade-60 deformed steel bars & 1,200 cement bags',
            ],
            [
                'project_id' => $alMadina->id,
                'vendor_name' => 'Margalla Crush & Lawrencepur Sand',
                'category' => 'Bricks, Sand & Crush',
                'payment_mode' => 'cash',
                'voucher_no' => 'VCH-AMH-509',
                'amount' => 1180000.00,
                'transaction_date' => '2026-09-14',
                'notes' => '14 dumpers crush, 10 dumpers sand & 45,000 Awwal bricks',
            ],
            [
                'project_id' => $alMadina->id,
                'vendor_name' => 'Haji Rehmatullah Grey Structure Team',
                'category' => 'Labor & Contractors',
                'payment_mode' => 'cash',
                'voucher_no' => 'VCH-AMH-518',
                'amount' => 1450000.00,
                'transaction_date' => '2026-10-05',
                'notes' => '3rd floor shuttering, steel fixing, and pouring labor bill',
            ],
            [
                'project_id' => $alMadina->id,
                'vendor_name' => 'Pakistan Cables & Popular Pipes',
                'category' => 'Electrical & Plumbing',
                'payment_mode' => 'bank',
                'voucher_no' => 'VCH-AMH-524',
                'amount' => 1920000.00,
                'transaction_date' => '2026-10-30',
                'notes' => 'Conduit piping, PPRC plumbing & main distribution panels',
            ],
            [
                'project_id' => $alMadina->id,
                'vendor_name' => 'Raza Crane & Concrete Pump Rentals',
                'category' => 'Machinery, Transport & Fuel',
                'payment_mode' => 'cash',
                'voucher_no' => 'VCH-AMH-531',
                'amount' => 420000.00,
                'transaction_date' => '2026-11-15',
                'notes' => 'Boom pump rental and generator diesel for slab pour',
            ],

            // Gulshan Villas Phase II
            [
                'project_id' => $gulshan->id,
                'vendor_name' => 'Master Tiles & Berger Paints Depot',
                'category' => 'Tiles, Paint & Finishing',
                'payment_mode' => 'bank',
                'voucher_no' => 'VCH-GVP-302',
                'amount' => 3150000.00,
                'transaction_date' => '2026-09-28',
                'notes' => 'Porcelain flooring tiles, weather-shield exterior & wall putty',
            ],
            [
                'project_id' => $gulshan->id,
                'vendor_name' => 'Karachi Sanitary & Clipsal Mart',
                'category' => 'Electrical & Plumbing',
                'payment_mode' => 'bank',
                'voucher_no' => 'VCH-GVP-311',
                'amount' => 1680000.00,
                'transaction_date' => '2026-10-16',
                'notes' => 'Porta sanitary ware, switches, DB boxes, and LED fixtures',
            ],
            [
                'project_id' => $gulshan->id,
                'vendor_name' => 'Ustad Saleem Finishing & Woodwork',
                'category' => 'Labor & Contractors',
                'payment_mode' => 'cash',
                'voucher_no' => 'VCH-GVP-319',
                'amount' => 980000.00,
                'transaction_date' => '2026-11-08',
                'notes' => 'Tile fixing, false ceiling, and kitchen cabinet installation',
            ],
            [
                'project_id' => $gulshan->id,
                'vendor_name' => 'Site Admin & Security Guards',
                'category' => 'Site Office & Misc',
                'payment_mode' => 'cash',
                'voucher_no' => 'VCH-GVP-326',
                'amount' => 265000.00,
                'transaction_date' => '2026-11-28',
                'notes' => 'Site office utilities, tea/petty cash, and guard salaries',
            ],

            // Royal Plaza
            [
                'project_id' => $royalPlaza->id,
                'vendor_name' => 'LDA Building Control & Legal Associates',
                'category' => 'Map Approvals & Legal',
                'payment_mode' => 'bank',
                'voucher_no' => 'VCH-RPL-004',
                'amount' => 2850000.00,
                'transaction_date' => '2026-09-29',
                'notes' => 'Commercial commercialization fee, soil test & structural drawings NOC',
            ],
            [
                'project_id' => $royalPlaza->id,
                'vendor_name' => 'Lahore Earthworks & Excavation Co.',
                'category' => 'Machinery, Transport & Fuel',
                'payment_mode' => 'bank',
                'voucher_no' => 'VCH-RPL-011',
                'amount' => 1750000.00,
                'transaction_date' => '2026-10-21',
                'notes' => 'Double-basement excavation and shoring mobilization',
            ],
            [
                'project_id' => $royalPlaza->id,
                'vendor_name' => 'Gulberg Site Camp & Surveying',
                'category' => 'Site Office & Misc',
                'payment_mode' => 'cash',
                'voucher_no' => 'VCH-RPL-018',
                'amount' => 310000.00,
                'transaction_date' => '2026-11-22',
                'notes' => 'Boundary hoarding sheets, container office & total station survey',
            ],
        ];

        foreach ($expenses as $entry) {
            Expense::create($entry);
        }
    }
}
