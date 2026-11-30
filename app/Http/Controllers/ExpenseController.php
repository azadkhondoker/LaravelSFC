<?php

namespace App\Http\Controllers;

use App\Models\FinancialEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ExpenseController extends Controller
{
    public function index()
    {
        $expenses = FinancialEntry::query()
            ->where('entry_type', 'expense')
            ->latest('entry_date')
            ->latest('id')
            ->paginate(15);
        $total = (float) FinancialEntry::where('entry_type', 'expense')->sum('amount');

        return view('expenses.index', compact('expenses', 'total'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());
        $receipt = $validated['receipt'] ?? null;
        unset($validated['receipt']);

        $receiptPath = $receipt?->store('financial-entry-receipts', 'local');
        if ($receipt && ! $receiptPath) {
            throw ValidationException::withMessages([
                'receipt' => 'Unable to store the expense receipt.',
            ]);
        }

        try {
            FinancialEntry::create([
                ...$validated,
                'entry_type' => 'expense',
                'receipt_path' => $receiptPath,
                'receipt_name' => $receipt ? substr($receipt->getClientOriginalName(), 0, 255) : null,
            ]);
        } catch (\Throwable $exception) {
            if ($receiptPath) {
                Storage::disk('local')->delete($receiptPath);
            }
            throw $exception;
        }

        return redirect()->route('expenses.index')->with('success', 'Expense recorded successfully.');
    }

    public function edit(FinancialEntry $expense)
    {
        $this->ensureExpense($expense);

        return view('expenses.edit', compact('expense'));
    }

    public function update(Request $request, FinancialEntry $expense)
    {
        $this->ensureExpense($expense);

        $validated = $request->validate($this->rules());
        $receipt = $validated['receipt'] ?? null;
        unset($validated['receipt']);

        $newReceiptPath = $receipt?->store('financial-entry-receipts', 'local');
        if ($receipt && ! $newReceiptPath) {
            throw ValidationException::withMessages([
                'receipt' => 'Unable to store the expense receipt.',
            ]);
        }

        $oldReceiptPath = $expense->receipt_path;
        try {
            $expense->update([
                ...$validated,
                'receipt_path' => $newReceiptPath ?: $oldReceiptPath,
                'receipt_name' => $receipt
                    ? substr($receipt->getClientOriginalName(), 0, 255)
                    : $expense->receipt_name,
            ]);
        } catch (\Throwable $exception) {
            if ($newReceiptPath) {
                Storage::disk('local')->delete($newReceiptPath);
            }
            throw $exception;
        }

        if ($newReceiptPath && $oldReceiptPath && $oldReceiptPath !== $newReceiptPath) {
            Storage::disk('local')->delete($oldReceiptPath);
        }

        return redirect()->route('expenses.index')->with('success', 'Expense updated successfully.');
    }

    public function destroy(FinancialEntry $expense)
    {
        $this->ensureExpense($expense);

        $receiptPath = $expense->receipt_path;
        $expense->delete();
        if ($receiptPath) {
            Storage::disk('local')->delete($receiptPath);
        }

        return redirect()->route('expenses.index')->with('success', 'Expense deleted successfully.');
    }

    public function receipt(FinancialEntry $expense)
    {
        $this->ensureExpense($expense);
        abort_unless($expense->receipt_path && Storage::disk('local')->exists($expense->receipt_path), 404);

        return Storage::disk('local')->download(
            $expense->receipt_path,
            $expense->receipt_name ?: basename($expense->receipt_path)
        );
    }

    private function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'entry_date' => ['required', 'date'],
            'note' => ['required', 'string', 'max:2000'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
        ];
    }

    private function ensureExpense(FinancialEntry $expense): void
    {
        abort_unless($expense->entry_type === 'expense', 404);
    }
}
