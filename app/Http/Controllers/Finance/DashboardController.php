<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\UtilityBilling;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const PERIODS = [
        'financial-year' => 'Current financial year',
        'quarter' => 'Current quarter',
        'month' => 'Current month',
    ];

    public function __invoke(Request $request): View
    {
        $selectedPeriod = $request->string('period')->toString();

        if (! array_key_exists($selectedPeriod, self::PERIODS)) {
            $selectedPeriod = 'financial-year';
        }

        [$periodStart, $periodEnd] = $this->periodRange($selectedPeriod);

        $periodInvoices = Invoice::query()
            ->whereBetween('issue_date', [$periodStart, $periodEnd])
            ->whereNotIn('status', [Invoice::STATUS_DRAFT, Invoice::STATUS_CANCELLED]);
        $periodPayments = Payment::query()
            ->valid()
            ->whereBetween('paid_at', [$periodStart->startOfDay(), $periodEnd->endOfDay()]);

        $expectedRevenue = (float) (clone $periodInvoices)->sum('total_amount');
        $collectedRevenue = (float) (clone $periodPayments)->sum('amount');

        $openInvoices = (clone $periodInvoices)
            ->where('status', '!=', Invoice::STATUS_ARCHIVED)
            ->with(['beneficiary:id,full_name_organization'])
            ->withSum('validPayments as payments_sum_amount', 'amount')
            ->get(['id', 'reference', 'beneficiary_id', 'due_date', 'description', 'total_amount']);
        $outstandingInvoices = $openInvoices->filter(fn (Invoice $invoice): bool => $invoice->balance() > 0);
        $overdueInvoices = $outstandingInvoices
            ->filter(fn (Invoice $invoice): bool => $invoice->due_date->lt(today()));

        $recentPayments = (clone $periodPayments)
            ->with([
                'beneficiary:id,full_name_organization',
                'invoice:id,reference,description',
            ])
            ->latest('paid_at')
            ->limit(6)
            ->get();

        $agingBuckets = array_fill_keys(Invoice::AGING_BUCKETS, 0.0);
        $overdueInvoices->each(function (Invoice $invoice) use (&$agingBuckets): void {
            $agingBuckets[$invoice->agingBucket()] += $invoice->balance();
        });

        $utilityBillings = UtilityBilling::query()
            ->whereBetween('billing_period', [$periodStart, $periodEnd]);

        $overdueTotal = (float) $overdueInvoices->sum(fn (Invoice $invoice): float => $invoice->balance());
        $outstandingTotal = (float) $outstandingInvoices->sum(fn (Invoice $invoice): float => $invoice->balance());
        $overNinetyDays = $overdueInvoices->filter(fn (Invoice $invoice): bool => $invoice->daysOverdue() > 90);

        return view('finance.dashboard', [
            'periodOptions' => self::PERIODS,
            'selectedPeriod' => $selectedPeriod,
            'periodLabel' => self::PERIODS[$selectedPeriod],
            'periodStart' => $periodStart,
            'periodEnd' => $periodEnd,
            'metrics' => [
                'expectedRevenue' => $expectedRevenue,
                'collectedRevenue' => $collectedRevenue,
                'collectionRate' => $this->percentage($collectedRevenue, $expectedRevenue),
                'outstandingBalance' => $outstandingTotal,
                'overdueInvoices' => $overdueInvoices->count(),
                'totalArrears' => $overdueTotal,
                'utilityCharges' => (float) (clone $utilityBillings)->sum('charge'),
                'recentPaymentCount' => $recentPayments->count(),
                'recentPaymentTotal' => (float) $recentPayments->sum('amount'),
            ],
            'agingBuckets' => $agingBuckets,
            'recentPayments' => $recentPayments,
            'overdueInvoiceList' => $overdueInvoices
                ->sortByDesc(fn (Invoice $invoice): float => $invoice->balance())
                ->take(5),
            'collectionTrends' => $this->collectionTrends($periodPayments, $periodStart, $periodEnd),
            'alerts' => [
                'overNinetyDaysCount' => $overNinetyDays->count(),
                'overNinetyDaysTotal' => (float) $overNinetyDays->sum(fn (Invoice $invoice): float => $invoice->balance()),
                'overdueCount' => $overdueInvoices->count(),
                'overdueTotal' => $overdueTotal,
                'abnormalUtilities' => (clone $utilityBillings)->where('is_abnormal', true)->count(),
            ],
        ]);
    }

    /**
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    private function periodRange(string $period): array
    {
        $now = CarbonImmutable::now();

        return match ($period) {
            'month' => [$now->startOfMonth(), $now->endOfMonth()],
            'quarter' => [$now->startOfQuarter(), $now->endOfQuarter()],
            default => $now->month >= 7
                ? [$now->setMonth(7)->startOfMonth(), $now->addYear()->setMonth(6)->endOfMonth()]
                : [$now->subYear()->setMonth(7)->startOfMonth(), $now->setMonth(6)->endOfMonth()],
        };
    }

    /**
     * @param  Builder<Payment>  $payments
     * @return Collection<int, array{label: string, amount: float, height: int}>
     */
    private function collectionTrends(
        Builder $payments,
        CarbonImmutable $periodStart,
        CarbonImmutable $periodEnd,
    ): Collection {
        $trendEnd = $periodEnd->min(CarbonImmutable::now())->endOfMonth();
        $trendStart = $trendEnd->subMonths(5)->startOfMonth()->max($periodStart->startOfMonth());
        $monthlyPayments = (clone $payments)
            ->whereBetween('paid_at', [$trendStart->startOfDay(), $trendEnd->endOfDay()])
            ->get(['paid_at', 'amount'])
            ->groupBy(fn (Payment $payment): string => $payment->paid_at->format('Y-m'))
            ->map(fn (Collection $month): float => (float) $month->sum('amount'));

        $months = collect();
        $month = $trendStart;

        while ($month->lte($trendEnd)) {
            $months->push([
                'label' => $month->format('M'),
                'amount' => (float) $monthlyPayments->get($month->format('Y-m'), 0),
            ]);
            $month = $month->addMonth();
        }

        $maximum = max(1.0, (float) $months->max('amount'));

        return $months->map(fn (array $item): array => [
            ...$item,
            'height' => (int) round(($item['amount'] / $maximum) * 100),
        ]);
    }

    private function percentage(float $value, float $total): float
    {
        return $total <= 0 ? 0.0 : round(($value / $total) * 100, 1);
    }
}
