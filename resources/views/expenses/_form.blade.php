@php($editing = isset($expense))
<div class="mb-3">
    <label for="amount" class="form-label">Amount <span class="text-danger">*</span></label>
    <input id="amount" type="number" name="amount" value="{{ old('amount', $editing ? $expense->amount : '') }}" min="0.01" max="9999999999.99" step="0.01" class="form-control @error('amount') is-invalid @enderror" required>
    @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="mb-3">
    <label for="entry_date" class="form-label">Date <span class="text-danger">*</span></label>
    <input id="entry_date" type="date" name="entry_date" value="{{ old('entry_date', $editing ? $expense->entry_date->format('Y-m-d') : now()->format('Y-m-d')) }}" class="form-control @error('entry_date') is-invalid @enderror" required>
    @error('entry_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="mb-3">
    <label for="note" class="form-label">Expense cause <span class="text-danger">*</span></label>
    <textarea id="note" name="note" rows="3" maxlength="2000" class="form-control @error('note') is-invalid @enderror" required>{{ old('note', $editing ? $expense->note : '') }}</textarea>
    @error('note')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="mb-3">
    <label for="receipt" class="form-label">Receipt (optional)</label>
    <input id="receipt" type="file" name="receipt" accept="image/jpeg,image/png,application/pdf,.jpg,.jpeg,.png,.pdf" class="form-control @error('receipt') is-invalid @enderror">
    <small class="form-text text-muted">JPG, PNG, or PDF; maximum 10 MB.</small>
    @error('receipt')<div class="invalid-feedback">{{ $message }}</div>@enderror
    @if ($editing && $expense->receipt_path)
        <a class="d-inline-block mt-2" href="{{ route('expenses.receipt', $expense) }}">View current receipt</a>
    @endif
</div>
