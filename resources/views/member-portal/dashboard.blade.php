@extends('member-portal.layout')

@section('title', 'Dashboard')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Welcome, {{ $member->name }}</h1>
        <div class="text-muted">Member ID: {{ $member->member_code }}</div>
    </div>
    <span class="badge text-bg-success">{{ ucfirst($member->status) }} member</span>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-3"><div class="card portal-card portal-stat"><div class="card-body"><span class="text-muted">Total deposited</span><strong>{{ number_format((float) $totalDeposited, 2) }}</strong></div></div></div>
    <div class="col-sm-6 col-lg-3"><div class="card portal-card portal-stat"><div class="card-body"><span class="text-muted">Current savings</span><strong>{{ number_format((float) $currentSavings, 2) }}</strong></div></div></div>
    <div class="col-sm-6 col-lg-3"><div class="card portal-card portal-stat"><div class="card-body"><span class="text-muted">Available to request</span><strong>{{ number_format((float) $availableSavings, 2) }}</strong></div></div></div>
    <div class="col-sm-6 col-lg-3"><div class="card portal-card portal-stat"><div class="card-body"><span class="text-muted">Pending withdrawals</span><strong>{{ $pendingWithdrawals }}</strong></div></div></div>
</div>

<section class="card portal-card mb-4">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h2 class="h5 mb-1">Your profit distribution</h2>
            <p class="text-muted small mb-0">See the complete income, expense, loss, reserve and capital-ratio calculation.</p>
        </div>
        <form method="GET" action="{{ route('member.dashboard') }}" class="d-flex flex-wrap align-items-end gap-2">
            <div>
                <label for="member-profit-month" class="form-label mb-1">Month</label>
                <select id="member-profit-month" name="month" class="form-select form-select-sm">
                    @foreach (range(1, 12) as $monthOption)
                        <option value="{{ $monthOption }}" @selected($profitMonth === $monthOption)>
                            {{ \Carbon\CarbonImmutable::create($profitYear, $monthOption, 1)->format('F') }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="member-profit-year" class="form-label mb-1">Year</label>
                <input id="member-profit-year" name="year" type="number" class="form-control form-control-sm" min="1900" max="{{ now()->year }}" value="{{ $profitYear }}" required>
            </div>
            <button type="submit" class="btn btn-sm btn-primary">Show</button>
        </form>
    </div>
    <div class="card-body">
        @foreach ([
            ['title' => \Carbon\CarbonImmutable::create($profitYear, $profitMonth, 1)->format('F Y').' monthly calculation', 'report' => $monthlyProfitDistribution, 'memberShare' => $monthlyMemberShare],
            ['title' => $profitYear.' yearly calculation', 'report' => $yearlyProfitDistribution, 'memberShare' => $yearlyMemberShare],
        ] as $profitView)
            @php($report = $profitView['report'])
            @php($memberShare = $profitView['memberShare'])
            <div class="{{ $loop->last ? '' : 'border-bottom mb-4 pb-4' }}">
                <h3 class="h6 mb-3">{{ $profitView['title'] }}</h3>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle mb-3">
                        <tbody>
                            <tr>
                                <th>Total income</th><td class="text-end">{{ number_format($report['total_income'] / 100, 2) }}</td>
                                <th>Expenses</th><td class="text-end">{{ number_format($report['expenses'] / 100, 2) }}</td>
                                <th>Losses</th><td class="text-end">{{ number_format($report['losses'] / 100, 2) }}</td>
                            </tr>
                            <tr>
                                <th>Net profit</th><td class="text-end fw-bold">{{ number_format($report['net_profit'] / 100, 2) }}</td>
                                <th>Organization (25%)</th><td class="text-end">{{ number_format($report['organization_share'] / 100, 2) }}</td>
                                <th>Risk fund (5%)</th><td class="text-end">{{ number_format($report['risk_fund'] / 100, 2) }}</td>
                            </tr>
                            <tr>
                                <th>Available to members</th><td class="text-end">{{ number_format($report['member_pool'] / 100, 2) }}</td>
                                <th>My capital</th><td class="text-end">{{ number_format(($memberShare['capital'] ?? 0) / 100, 2) }}</td>
                                <th>My capital ratio</th><td class="text-end">{{ number_format($memberShare['ratio'] ?? 0, 4) }}%</td>
                            </tr>
                            <tr class="table-primary">
                                <th colspan="5">My profit share</th>
                                <td class="text-end fw-bold">{{ number_format(($memberShare['share'] ?? 0) / 100, 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <h4 class="small fw-bold">Income sources</h4>
                <div class="table-responsive">
                    <table class="table table-sm table-striped mb-0">
                        <tbody>
                            <tr><td>Recorded profit entries</td><td class="text-end">{{ number_format($report['income']['other_profit'] / 100, 2) }}</td></tr>
                            <tr><td>Collected loan interest</td><td class="text-end">{{ number_format($report['income']['loan_interest'] / 100, 2) }}</td></tr>
                            <tr><td>Recorded and installment fines</td><td class="text-end">{{ number_format($report['income']['fines'] / 100, 2) }}</td></tr>
                            <tr><td>Realized land-sale profit</td><td class="text-end">{{ number_format($report['income']['land_profit'] / 100, 2) }}</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach
        <p class="small text-muted mt-3 mb-0">Capital ratio uses cumulative installments less approved withdrawals through the end of each period. Installment principal is not counted as income. Member shares are rounded to cents and the complete distribution pool is allocated.</p>
    </div>
</section>

<div class="row g-4">
    <div class="col-lg-6">
        <section class="card portal-card h-100">
            <div class="card-header bg-white"><h2 class="h5 mb-0">Recent notices</h2></div>
            <div class="list-group list-group-flush">
                @forelse ($recentPosts as $post)
                    <article class="list-group-item">
                        <h3 class="h6 mb-1">{{ $post->title }}</h3>
                        <small class="text-muted">{{ ($post->post_date ?? $post->created_at)->format('M d, Y') }}</small>
                        <p class="mb-0 mt-2">{{ \Illuminate\Support\Str::limit($post->content, 180) }}</p>
                    </article>
                @empty
                    <div class="list-group-item text-muted">There are no notices yet.</div>
                @endforelse
            </div>
            <div class="card-body"><a href="{{ route('member.notices') }}">View all notices</a></div>
        </section>
    </div>
    <div class="col-lg-6">
        <section class="card portal-card h-100">
            <div class="card-header bg-white"><h2 class="h5 mb-0">Your recent requests</h2></div>
            <div class="card-body">
                <h3 class="h6">Withdrawals</h3>
                @forelse ($recentWithdrawals as $withdrawal)
                    <div class="border-bottom py-2">
                        {{ number_format((float) $withdrawal->amount, 2) }}
                        <span class="badge text-bg-secondary">{{ ucfirst($withdrawal->status) }}</span>
                        @if ($withdrawal->status === 'rejected' && $withdrawal->admin_note)
                            <div class="small text-danger">Cancellation reason: {{ $withdrawal->admin_note }}</div>
                        @endif
                    </div>
                @empty
                    <p class="text-muted">No withdrawal requests yet.</p>
                @endforelse
                <h3 class="h6 mt-3">Loan applications</h3>
                @forelse ($recentApplications as $application)
                    <div class="border-bottom py-2">
                        {{ number_format((float) $application->amount, 2) }}
                        <span class="badge text-bg-secondary">{{ ucfirst($application->status) }}</span>
                        @if ($application->status === 'rejected' && $application->admin_note)
                            <div class="small text-danger">Cancellation reason: {{ $application->admin_note }}</div>
                        @endif
                    </div>
                @empty
                    <p class="text-muted">No loan applications yet.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection
