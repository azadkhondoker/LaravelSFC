@extends('layouts.master')

@section('content')
<div class="container-fluid">
    <div class="mb-4">
        <h1>Expenses</h1>
        <p class="text-muted mb-0">Record expenses separately. Changes are reflected in the adjusted total automatically.</p>
    </div>
    @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger">Please review the highlighted fields.</div>@endif

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card"><div class="card-body">
                <h2 class="h5">Add expense</h2>
                <form action="{{ route('expenses.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @include('expenses._form')
                    <button type="submit" class="btn btn-primary">Save expense</button>
                </form>
            </div></div>
        </div>

        <div class="col-lg-8">
            <div class="card mb-3"><div class="card-body">
                <h2 class="h6 text-muted mb-1">Total expenses</h2>
                <strong class="fs-4">{{ number_format($total, 2) }}</strong>
            </div></div>
            <div class="card"><div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr><th>Date</th><th>Expense cause</th><th>Receipt</th><th class="text-end">Amount</th><th></th></tr>
                    </thead>
                    <tbody>
                    @forelse ($expenses as $expense)
                        <tr>
                            <td>{{ $expense->entry_date->format('Y-m-d') }}</td>
                            <td>{{ $expense->note }}</td>
                            <td>
                                @if ($expense->receipt_path)
                                    <a href="{{ route('expenses.receipt', $expense) }}">View receipt</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="text-end">{{ number_format((float) $expense->amount, 2) }}</td>
                            <td class="text-nowrap">
                                <a href="{{ route('expenses.edit', $expense) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                <form action="{{ route('expenses.destroy', $expense) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this expense? The total will be recalculated.')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No expenses recorded.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div></div>
            <div class="mt-3">{{ $expenses->links() }}</div>
        </div>
    </div>
</div>
@endsection
