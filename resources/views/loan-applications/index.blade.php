@extends('layouts.master')

@section('content')
<div class="container-fluid members-page">
    <div class="member-page-header">
        <div>
            <h1>Loan applications</h1>
            <p>Review member requests and share a reason whenever an application is cancelled.</p>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="card members-card">
        <div class="table-responsive">
            <table class="table members-table align-middle">
                <thead>
                    <tr><th>Member</th><th>Submitted</th><th class="text-end">Amount</th><th>Duration</th><th>Purpose / admin note</th><th>Status</th><th>Action</th></tr>
                </thead>
                <tbody>
                    @forelse ($applications as $application)
                        <tr>
                            <td>
                                <span class="member-name">{{ $application->member->name ?? 'Member unavailable' }}</span>
                                @if ($application->member)<span class="member-code">{{ $application->member->member_code }}</span>@endif
                            </td>
                            <td>{{ $application->created_at->format('M d, Y') }}</td>
                            <td class="text-end">{{ number_format((float) $application->amount, 2) }}</td>
                            <td>{{ $application->duration_months }} months</td>
                            <td>
                                <div>{{ $application->purpose }}</div>
                                @if ($application->admin_note)<small class="text-muted">Admin: {{ $application->admin_note }}</small>@endif
                            </td>
                            <td>{{ ucfirst($application->status) }}</td>
                            <td>
                                @can('edit members')
                                    @if ($application->status === 'pending')
                                        <form method="POST" action="{{ route('loan-applications.approve', $application) }}" class="d-flex gap-1 mb-1">
                                            @csrf
                                            <input name="admin_note" class="form-control form-control-sm" maxlength="2000" placeholder="Optional note" aria-label="Approval note for application {{ $application->id }}">
                                            <button class="btn btn-sm btn-success" type="submit">Approve</button>
                                        </form>
                                        <form method="POST" action="{{ route('loan-applications.reject', $application) }}" class="d-flex gap-1">
                                            @csrf
                                            <input name="admin_note" class="form-control form-control-sm" maxlength="2000" placeholder="Cancellation reason" aria-label="Cancellation reason for application {{ $application->id }}" required>
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Cancel</button>
                                        </form>
                                    @else
                                        <span class="text-muted">{{ $application->reviewer->name ?? '—' }}</span>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="members-empty"><strong>No loan applications</strong><span class="text-muted">Member applications will appear here.</span></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($applications->hasPages())
            <div class="members-pagination">{{ $applications->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
</div>
@endsection
