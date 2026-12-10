<?php

namespace Database\Seeders;

use App\Models\Beneficiary;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class FinanceDemoSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call(BeneficiarySeeder::class);

        $administrator = User::query()
            ->where('email', 'admin@upams.local')
            ->firstOrFail();

        $beneficiaries = Beneficiary::query()
            ->whereIn('reference', [
                'BEN-000001',
                'BEN-000002',
                'BEN-000003',
                'BEN-000004',
                'BEN-000005',
                'BEN-000006',
                'BEN-000007',
                'BEN-000008',
            ])
            ->get()
            ->keyBy('reference');

        $invoices = [
            ['INV-20261005-0001', 'BEN-000001', '2026-10-05', '2026-11-05', 'October 2026 rent for the Main Campus bookshop premises.', 850000, 0, Invoice::STATUS_ISSUED],
            ['INV-20261105-0002', 'BEN-000001', '2026-11-05', '2026-12-05', 'November 2026 rent for the Main Campus bookshop premises.', 850000, 0, Invoice::STATUS_ISSUED],
            ['INV-20261101-0003', 'BEN-000002', '2026-11-01', '2026-11-30', 'November 2026 staff housing rent.', 400000, 0, Invoice::STATUS_ISSUED],
            ['INV-20261001-0004', 'BEN-000003', '2026-10-01', '2026-11-15', 'Quarter four rent for the Nagongera Campus stationery outlet.', 1800000, 0, Invoice::STATUS_ISSUED],
            ['INV-20261003-0005', 'BEN-000004', '2026-10-03', '2026-11-03', 'Quarter four premises charge for the Arapai Campus agro-input outlet.', 1200000, 0, Invoice::STATUS_ISSUED],
            ['INV-20261201-0006', 'BEN-000005', '2026-12-01', '2026-12-31', 'December 2026 rent for the Namasagali Campus canteen.', 650000, 0, Invoice::STATUS_ISSUED],
            ['INV-20261210-0007', 'BEN-000006', '2026-12-10', '2027-01-10', 'Quarter one 2027 student centre service concession.', 900000, 0, Invoice::STATUS_DRAFT],
            ['INV-20261202-0008', 'BEN-000007', '2026-12-02', '2026-12-31', 'Quarter four demonstration farm use charge at Pallisa Campus.', 1500000, 0, Invoice::STATUS_ISSUED],
            ['INV-20261108-0009', 'BEN-000008', '2026-11-08', '2026-12-08', 'November 2026 utilities contribution for the student guild offices.', 320000, 0, Invoice::STATUS_ISSUED],
            ['INV-20261208-0010', 'BEN-000002', '2026-12-08', '2027-01-08', 'December 2026 staff housing rent.', 400000, 0, Invoice::STATUS_ISSUED],
            ['INV-20261205-0011', 'BEN-000003', '2026-12-05', '2026-12-20', 'December 2026 rent for the Nagongera Campus stationery outlet.', 600000, 0, Invoice::STATUS_ISSUED],
            ['INV-20261110-0012', 'BEN-000005', '2026-11-10', '2026-12-01', 'November 2026 waste collection and utilities contribution.', 180000, 0, Invoice::STATUS_ISSUED],
        ];

        $payments = [
            ['RCT-20261104-0001', 'INV-20261005-0001', '2026-11-04 10:15:00', 850000, 'Bank Transfer', 'EFT-20261104-1842', 'Full settlement of October bookshop rent.'],
            ['RCT-20261204-0002', 'INV-20261105-0002', '2026-12-04 14:30:00', 500000, 'Mobile Money', 'MOMO-20261204-7316', 'Part payment toward November bookshop rent.'],
            ['RCT-20261102-0003', 'INV-20261003-0005', '2026-11-02 09:40:00', 1200000, 'Bank Transfer', 'EFT-20261102-4927', 'Full settlement of the quarter four premises charge.'],
            ['RCT-20261209-0004', 'INV-20261201-0006', '2026-12-09 11:20:00', 300000, 'Cash', 'CASH-20261209-0118', 'Part payment for December canteen rent.'],
            ['RCT-20261206-0005', 'INV-20261108-0009', '2026-12-06 15:05:00', 320000, 'Bank Transfer', 'EFT-20261206-2654', 'Full settlement of the November utilities contribution.'],
        ];

        DB::transaction(function () use ($administrator, $beneficiaries, $invoices, $payments): void {
            $createdInvoices = collect();

            foreach ($invoices as [$reference, $beneficiaryReference, $issueDate, $dueDate, $description, $subtotal, $taxAmount, $status]) {
                $beneficiary = $beneficiaries->get($beneficiaryReference);

                if (! $beneficiary instanceof Beneficiary) {
                    throw new RuntimeException("Beneficiary {$beneficiaryReference} is required for finance demo data.");
                }

                $invoice = Invoice::query()->updateOrCreate(
                    ['reference' => $reference],
                    [
                        'beneficiary_id' => $beneficiary->getKey(),
                        'campus_id' => $beneficiary->campus_id,
                        'agreement_reference' => 'AGR-'.$beneficiary->reference.'-2026',
                        'issue_date' => $issueDate,
                        'due_date' => $dueDate,
                        'description' => $description,
                        'subtotal' => $subtotal,
                        'tax_amount' => $taxAmount,
                        'total_amount' => $subtotal + $taxAmount,
                        'status' => $status,
                        'created_by' => $administrator->getKey(),
                        'updated_by' => $administrator->getKey(),
                    ],
                );

                $createdInvoices->put($reference, $invoice);
            }

            foreach ($payments as [$receiptNumber, $invoiceReference, $paidAt, $amount, $paymentMethod, $paymentReference, $notes]) {
                $invoice = $createdInvoices->get($invoiceReference);

                if (! $invoice instanceof Invoice) {
                    throw new RuntimeException("Invoice {$invoiceReference} is required for finance demo data.");
                }

                Payment::query()->updateOrCreate(
                    ['receipt_number' => $receiptNumber],
                    [
                        'invoice_id' => $invoice->getKey(),
                        'beneficiary_id' => $invoice->beneficiary_id,
                        'campus_id' => $invoice->campus_id,
                        'paid_at' => $paidAt,
                        'amount' => $amount,
                        'payment_method' => $paymentMethod,
                        'payment_reference' => $paymentReference,
                        'notes' => $notes,
                        'status' => Payment::STATUS_RECORDED,
                        'created_by' => $administrator->getKey(),
                        'updated_by' => $administrator->getKey(),
                    ],
                );
            }
        });
    }
}
