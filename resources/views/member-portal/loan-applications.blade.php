@extends('member-portal.layout')

@section('title', 'Loan applications')

@section('content')
<h1 class="h3 mb-4">Loan applications</h1>
<div class="card portal-card mb-4">
    <div class="card-header bg-white"><h2 class="h5 mb-0">Apply for a loan</h2></div>
    <div class="card-body">
        <form method="POST" action="{{ route('member.loan-applications.store') }}" class="row g-3">
            @csrf
            <div class="col-md-4">
                <label for="amount" class="form-label">Requested amount</label>
                <input id="amount" name="amount" type="number" min="0.01" max="9999999999.99" step="0.01" value="{{ old('amount') }}" class="form-control" required>
                @error('amount')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label for="duration_months" class="form-label">Requested duration (months)</label>
                <input id="duration_months" name="duration_months" type="number" min="1" max="6000" value="{{ old('duration_months') }}" class="form-control" required>
                @error('duration_months')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label for="purpose" class="form-label">Purpose / details</label>
                <textarea id="purpose" name="purpose" rows="3" maxlength="2000" class="form-control" required>{{ old('purpose') }}</textarea>
                @error('purpose')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
            <div class="col-12"><button class="btn btn-primary" type="submit">Submit loan application</button></div>
        </form>
    </div>
</div>

<div class="card portal-card">
    <div class="card-header bg-white"><h2 class="h5 mb-0">Your applications</h2></div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Submitted</th><th class="text-end">Amount</th><th>Duration</th><th>Purpose / admin response</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($applications as $application)
                    <tr>
                        <td>{{ $application->created_at->format('M d, Y') }}</td>
                        <td class="text-end">{{ number_format((float) $application->amount, 2) }}</td>
                        <td>{{ $application->duration_months }} months</td>
                        <td>
                            <div>{{ $application->purpose }}</div>
                            @if ($application->admin_note)
                                <div class="{{ $application->status === 'rejected' ? 'text-danger' : 'text-muted' }}">
                                    {{ $application->status === 'rejected' ? 'Cancellation reason: ' : 'Admin note: ' }}{{ $application->admin_note }}
                                </div>
                            @endif
                        </td>
                        <td>{{ ucfirst($application->status) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No loan applications yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $applications->links('pagination::bootstrap-5') }}</div>
@endsection
