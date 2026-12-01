<?php

namespace App\Services;

use App\Models\FinancialEntry;
use App\Models\Installment;
use App\Models\LandSale;
use App\Models\LoanPayment;
use App\Models\Member;
use App\Models\Withdrawal;
use Carbon\CarbonImmutable;

class ProfitDistribution
{
    public function __construct(
        private readonly InvestmentSavings $amounts,
        private readonly FinancialSummary $financialSummary,
    ) {
    }

    /**
     * @return array{
     *     income: array<string, int>,
     *     total_income: int,
     *     expenses: int,
     *     losses: int,
     *     net_profit: int,
     *     organization_share: int,
     *     risk_fund: int,
     *     member_pool: int,
     *     capital_total: int,
     *     members: array<int, array{member_id: int, name: string, member_code: string, capital: int, ratio: float, share: int}>
     * }
     */
    public function calculate(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $entries = FinancialEntry::query()
            ->whereBetween('entry_date', [$start->toDateString(), $end->toDateString()]);
        $otherProfit = $this->amounts->toMinorUnits((string) (clone $entries)->where('entry_type', 'profit')->sum('amount'));
        $fineEntries = $this->amounts->toMinorUnits((string) (clone $entries)->where('entry_type', 'fine')->sum('amount'));
        $expense = $this->amounts->toMinorUnits((string) (clone $entries)->where('entry_type', 'expense')->sum('amount'));
        $entryLoss = $this->amounts->toMinorUnits((string) (clone $entries)->where('entry_type', 'loss')->sum('amount'));
        $interest = $this->amounts->toMinorUnits((string) LoanPayment::query()
            ->whereBetween('paid_at', [$start->toDateString(), $end->toDateString()])
            ->sum('interest'));
        $installmentFine = $this->amounts->toMinorUnits((string) Installment::query()
            ->whereBetween('paid_at', [$start->toDateString(), $end->toDateString()])
            ->sum('fine_amount'));

        $landProfit = 0;
        foreach (LandSale::query()
            ->with('land')
            ->whereBetween('sold_at', [$start->toDateString(), $end->toDateString()])
            ->get() as $sale) {
            $landProfit += $this->financialSummary->landSaleProfitFor($sale);
        }

        $income = [
            'other_profit' => $otherProfit,
            'loan_interest' => $interest,
            'fines' => $fineEntries + $installmentFine,
            'land_profit' => max(0, $landProfit),
        ];
        $totalIncome = array_sum($income);
        $losses = $entryLoss + max(0, -$landProfit);
        $netProfit = $totalIncome - $expense - $losses;
        $positiveProfit = max(0, $netProfit);
        $organizationShare = intdiv($positiveProfit * 25 + 50, 100);
        $riskFund = intdiv($positiveProfit * 5 + 50, 100);
        $memberPool = $positiveProfit - $organizationShare - $riskFund;

        $capitalByMember = $this->capitalByMember($end);
        $capitalTotal = array_sum($capitalByMember);
        $members = [];

        if ($capitalTotal > 0) {
            foreach (Member::withTrashed()->whereIn('id', array_keys($capitalByMember))->get() as $member) {
                $capital = $capitalByMember[$member->id];
                $exactShare = $memberPool * ($capital / $capitalTotal);
                $baseShare = (int) floor($exactShare);
                $members[] = [
                    'member_id' => $member->id,
                    'name' => $member->name,
                    'member_code' => $member->member_code,
                    'capital' => $capital,
                    'ratio' => $capital / $capitalTotal * 100,
                    'share' => $baseShare,
                    'remainder' => $exactShare - $baseShare,
                ];
            }

            $remainingCents = $memberPool - array_sum(array_column($members, 'share'));
            $allocationOrder = array_keys($members);
            usort($allocationOrder, fn (int $left, int $right): int =>
                ($members[$right]['remainder'] <=> $members[$left]['remainder'])
                ?: ($members[$left]['member_id'] <=> $members[$right]['member_id'])
            );
            for ($index = 0; $index < $remainingCents; $index++) {
                $members[$allocationOrder[$index]]['share']++;
            }

            usort($members, fn (array $left, array $right): int =>
                $left['member_id'] <=> $right['member_id']
            );
        }

        foreach ($members as &$member) {
            unset($member['remainder']);
        }
        unset($member);

        return [
            'income' => $income,
            'total_income' => $totalIncome,
            'expenses' => $expense,
            'losses' => $losses,
            'net_profit' => $netProfit,
            'organization_share' => $organizationShare,
            'risk_fund' => $riskFund,
            'member_pool' => $memberPool,
            'capital_total' => $capitalTotal,
            'members' => $members,
        ];
    }

    /**
     * @return array<int, int>
     */
    private function capitalByMember(CarbonImmutable $end): array
    {
        $endDate = $end->toDateString();
        $deposits = Installment::query()
            ->where('paid_at', '<=', $endDate)
            ->selectRaw('member_id, SUM(amount) as total')
            ->groupBy('member_id')
            ->pluck('total', 'member_id');
        $withdrawals = Withdrawal::query()
            ->where('status', Withdrawal::APPROVED)
            ->where('withdrawal_date', '<=', $endDate)
            ->selectRaw('member_id, SUM(amount) as total')
            ->groupBy('member_id')
            ->pluck('total', 'member_id');

        $memberIds = $deposits->keys()->merge($withdrawals->keys())->unique();
        $capital = [];
        foreach ($memberIds as $memberId) {
            $deposited = $this->amounts->toMinorUnits((string) ($deposits[$memberId] ?? '0'));
            $withdrawn = $this->amounts->toMinorUnits((string) ($withdrawals[$memberId] ?? '0'));
            $balance = max(0, $deposited - $withdrawn);

            if ($balance > 0) {
                $capital[(int) $memberId] = $balance;
            }
        }

        return $capital;
    }
}
