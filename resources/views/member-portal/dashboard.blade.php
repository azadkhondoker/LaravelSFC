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
