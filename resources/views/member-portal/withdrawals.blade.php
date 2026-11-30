@extends('member-portal.layout')

@section('title', 'Withdrawal requests')

@section('content')
<h1 class="h3 mb-4">Withdrawal requests</h1>
<div class="card portal-card mb-4">
    <div class="card-header bg-white">
        <h2 class="h5 mb-1">Request a withdrawal</h2>
        <div class="small text-muted">Available savings: {{ number_format((float) $availableSavings, 2) }}. Admin approval is required.</div>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('member.withdrawals.store') }}" class="row g-3">
            @csrf
            <div class="col-md-4">
                <label for="amount" class="form-label">Amount</label>
                <input id="amount" name="amount" type="number" min="0.01" max="999999999999.99" step="0.01" value="{{ old('amount') }}" class="form-control" required>
                @error('amount')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label for="withdrawal_date" class="form-label">Requested withdrawal date</label>
                <input id="withdrawal_date" name="withdrawal_date" type="date" min="{{ now()->toDateString() }}" value="{{ old('withdrawal_date', now()->toDateString()) }}" class="form-control" required>
                @error('withdrawal_date')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label for="reason" class="form-label">Reason (optional)</label>
                <input id="reason" name="reason" maxlength="1000" value="{{ old('reason') }}" class="form-control">
                @error('reason')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
            <div class="col-12"><button class="btn btn-primary" type="submit">Send withdrawal request</button></div>
        </form>
    </div>
</div>

<div class="card portal-card">
    <div class="card-header bg-white"><h2 class="h5 mb-0">Your withdrawal history</h2></div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Request date</th><th class="text-end">Amount</th><th>Status</th><th>Reason / admin response</th></tr></thead>
            <tbody>
                @forelse ($withdrawals as $withdrawal)
                    <tr>
                        <td>{{ $withdrawal->withdrawal_date->format('M d, Y') }}</td>
                        <td class="text-end">{{ number_format((float) $withdrawal->amount, 2) }}</td>
                        <td>{{ ucfirst($withdrawal->status) }}</td>
                        <td>
                            @if ($withdrawal->reason)<div>{{ $withdrawal->reason }}</div>@endif
                            @if ($withdrawal->admin_note)
                                <div class="{{ $withdrawal->status === 'rejected' ? 'text-danger' : 'text-muted' }}">
                                    {{ $withdrawal->status === 'rejected' ? 'Cancellation reason: ' : 'Admin note: ' }}{{ $withdrawal->admin_note }}
                                </div>
                            @endif
                            @if (!$withdrawal->reason && !$withdrawal->admin_note)—@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">No withdrawal requests yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $withdrawals->links('pagination::bootstrap-5') }}</div>
@endsection
