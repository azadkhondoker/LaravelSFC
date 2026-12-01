@extends('layouts.master')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1">Profit distribution</h1>
            <p class="text-muted mb-0">Net profit is shared 25% with the organization, 5% with the risk fund, and the balance by member capital ratio.</p>
        </div>
        <form method="GET" action="{{ route('profits.index') }}" class="d-flex flex-wrap align-items-end gap-2">
            <div>
                <label for="profit-month" class="form-label mb-1">Month</label>
                <select id="profit-month" name="month" class="form-select">
                    @foreach (range(1, 12) as $monthOption)
                        <option value="{{ $monthOption }}" @selected($month === $monthOption)>
                            {{ \Carbon\CarbonImmutable::create($year, $monthOption, 1)->format('F') }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="profit-year" class="form-label mb-1">Year</label>
                <input id="profit-year" name="year" type="number" class="form-control" min="1900" max="{{ now()->year }}" value="{{ $year }}" required>
            </div>
            <button type="submit" class="btn btn-primary">Show calculation</button>
        </form>
    </div>

    @foreach ([
        ['title' => \Carbon\CarbonImmutable::create($year, $month, 1)->format('F Y').' distribution', 'report' => $monthly],
        ['title' => $year.' yearly distribution', 'report' => $yearly],
    ] as $distributionView)
        @php($report = $distributionView['report'])
        <section class="card mb-4">
            <div class="card-header bg-white"><h2 class="h5 mb-0">{{ $distributionView['title'] }}</h2></div>
            <div class="card-body">
                <div class="table-responsive mb-4">
                    <table class="table table-bordered align-middle mb-0">
                        <tbody>
                            <tr>
                                <th>Total income</th>
                                <td class="text-end">{{ number_format($report['total_income'] / 100, 2) }}</td>
                                <th>Expenses</th>
                                <td class="text-end">{{ number_format($report['expenses'] / 100, 2) }}</td>
                                <th>Losses</th>
                                <td class="text-end">{{ number_format($report['losses'] / 100, 2) }}</td>
                            </tr>
                            <tr>
                                <th>Net profit (income - expenses - losses)</th>
                                <td class="text-end fw-bold">{{ number_format($report['net_profit'] / 100, 2) }}</td>
                                <th>Organization (25%)</th>
                                <td class="text-end">{{ number_format($report['organization_share'] / 100, 2) }}</td>
                                <th>Risk fund (5%)</th>
                                <td class="text-end">{{ number_format($report['risk_fund'] / 100, 2) }}</td>
                            </tr>
                            <tr>
                                <th>Member distribution pool</th>
                                <td class="text-end fw-bold">{{ number_format($report['member_pool'] / 100, 2) }}</td>
                                <th>Capital used for ratio</th>
                                <td class="text-end" colspan="3">{{ number_format($report['capital_total'] / 100, 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <h3 class="h6">Income detail</h3>
                <div class="table-responsive mb-4">
                    <table class="table table-sm table-striped mb-0">
                        <thead><tr><th>Source</th><th class="text-end">Amount</th></tr></thead>
                        <tbody>
                            <tr><td>Recorded profit entries</td><td class="text-end">{{ number_format($report['income']['other_profit'] / 100, 2) }}</td></tr>
                            <tr><td>Collected loan interest</td><td class="text-end">{{ number_format($report['income']['loan_interest'] / 100, 2) }}</td></tr>
                            <tr><td>Recorded and installment fines</td><td class="text-end">{{ number_format($report['income']['fines'] / 100, 2) }}</td></tr>
                            <tr><td>Realized land-sale profit</td><td class="text-end">{{ number_format($report['income']['land_profit'] / 100, 2) }}</td></tr>
                            <tr class="fw-bold"><td>Total income</td><td class="text-end">{{ number_format($report['total_income'] / 100, 2) }}</td></tr>
                        </tbody>
                    </table>
                </div>

                <h3 class="h6">Member allocation</h3>
                @if (count($report['members']))
                    <div class="table-responsive">
                        <table class="table table-striped align-middle mb-0">
                            <thead>
                                <tr><th>Member</th><th>Member ID</th><th class="text-end">Capital</th><th class="text-end">Capital ratio</th><th class="text-end">Profit share</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($report['members'] as $memberDistribution)
                                    <tr>
                                        <td>{{ $memberDistribution['name'] }}</td>
                                        <td>{{ $memberDistribution['member_code'] }}</td>
                                        <td class="text-end">{{ number_format($memberDistribution['capital'] / 100, 2) }}</td>
                                        <td class="text-end">{{ number_format($memberDistribution['ratio'], 4) }}%</td>
                                        <td class="text-end">{{ number_format($memberDistribution['share'] / 100, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-muted mb-0">No member capital is available for this period. There is no member distribution.</p>
                @endif
            </div>
        </section>
    @endforeach

    <p class="small text-muted">Capital ratio is calculated from each member's cumulative installments less approved withdrawals through the end of the selected period. Installment principal is capital, not income. A negative net profit does not create a distribution.</p>
</div>
@endsection
