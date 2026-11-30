@extends('layouts.master')

@section('content')
<div class="container-fluid">
    @if (isset($type))
        @php
            $reportTitles = [
                'profit' => 'Profit history',
                'interest' => 'Interest income history',
                'fine' => 'Fine history',
                'loss' => 'Loss history',
            ];
            $detailHeadings = [
                'profit' => 'Profit account / source',
                'interest' => 'Client',
                'fine' => 'Fine reason',
                'loss' => 'Loss account / reason',
            ];
        @endphp
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="mb-0">{{ $reportTitles[$type] }}</h1>
            <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">Back to dashboard</a>
        </div>
        <form action="{{ route('investments.financial-entries.index') }}" method="GET" class="row g-3 align-items-end mb-4">
            <input type="hidden" name="type" value="{{ $type }}">
            <div class="col-sm-4 col-md-3">
                <label for="report-month" class="form-label">Month</label>
                <select id="report-month" name="month" class="form-select">
                    @foreach (range(1, 12) as $optionMonth)
                        <option value="{{ $optionMonth }}" @selected($month === $optionMonth)>
                            {{ date('F', mktime(0, 0, 0, $optionMonth, 1)) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-4 col-md-3">
                <label for="report-year" class="form-label">Year</label>
                <input id="report-year" type="number" name="year" value="{{ $year }}" min="1900" max="{{ now()->year }}" class="form-control">
            </div>
            <div class="col-sm-4 col-md-3">
                <button type="submit" class="btn btn-primary">Show report</button>
            </div>
        </form>
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="card"><div class="card-body">
                    <h2 class="h6 text-muted">Monthly total — {{ date('F', mktime(0, 0, 0, $month, 1)) }} {{ $year }}</h2>
                    <strong class="fs-4">{{ number_format($monthlyTotal, 2) }}</strong>
                </div></div>
            </div>
            <div class="col-md-6">
                <div class="card"><div class="card-body">
                    <h2 class="h6 text-muted">Yearly total — {{ $year }}</h2>
                    <strong class="fs-4">{{ number_format($yearlyTotal, 2) }}</strong>
                </div></div>
            </div>
        </div>
        <div class="card">
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Serial</th>
                            <th scope="col">Date</th>
                            <th scope="col">Member / Profile</th>
                            <th scope="col">{{ $detailHeadings[$type] }}</th>
                            <th scope="col" class="text-end">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($records as $record)
                            <tr>
                                <td>{{ $records->firstItem() + $loop->index }}</td>
                                <td>{{ $record['date']->format('Y-m-d') }}</td>
                                <td>
                                    @if ($record['profile_name'])
                                        @if ($record['profile_url'])
                                            <a href="{{ $record['profile_url'] }}">{{ $record['profile_name'] }}</a>
                                        @else
                                            {{ $record['profile_name'] }}
                                        @endif
                                        @if ($record['profile_code'])
                                            <br><small class="text-muted">{{ $record['profile_code'] }}</small>
                                        @endif
                                    @else
                                        <span class="text-muted">Not member-specific</span>
                                    @endif
                                </td>
                                <td>
                                    {{ $record['details'] }}
                                </td>
                                <td class="text-end">{{ number_format($record['amount'], 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">No records found.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <th scope="row" colspan="4" class="text-end">Monthly total</th>
                            <th class="text-end">{{ number_format($monthlyTotal, 2) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        <div class="mt-3">{{ $records->links() }}</div>
    @else
    <div class="mb-4">
        <h1>Financial history</h1>
        <p class="text-muted mb-0">Profit, loss, and fine entries. Expenses are managed separately.</p>
    </div>
    @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif

    <div class="card"><div class="table-responsive">
        <table class="table table-striped mb-0">
            <thead><tr><th>Date</th><th>Type</th><th>Member</th><th>Description</th><th class="text-end">Amount</th><th></th></tr></thead>
            <tbody>
            @forelse ($entries as $entry)
                <tr>
                    <td>{{ $entry->entry_date->format('Y-m-d') }}</td>
                    <td>{{ ucfirst($entry->entry_type) }}</td>
                    <td>{{ $entry->member?->name ?? '—' }}</td>
                    <td>{{ $entry->note }}</td>
                    <td class="text-end">{{ number_format((float) $entry->amount, 2) }}</td>
                    <td>
                        <form action="{{ route('investments.financial-entries.destroy', $entry) }}" method="POST" onsubmit="return confirm('Delete this financial entry? The dashboard totals will be recalculated.')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">No financial entries recorded.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div>
    <div class="mt-3">{{ $entries->links() }}</div>
    </div>
    @endif
</div>
@endsection
