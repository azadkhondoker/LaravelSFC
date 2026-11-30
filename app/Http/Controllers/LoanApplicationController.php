<?php

namespace App\Http\Controllers;

use App\Models\LoanApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LoanApplicationController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:view members')->only('index');
        $this->middleware('permission:edit members')->only(['approve', 'reject']);
    }

    public function index()
    {
        $applications = LoanApplication::with(['member', 'reviewer'])
            ->latest()
            ->paginate(15);

        return view('loan-applications.index', compact('applications'));
    }

    public function approve(Request $request, LoanApplication $application)
    {
        $data = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->decide($application, LoanApplication::APPROVED, $request->user()->id, $data['admin_note'] ?? null);

        return back()->with('success', 'Loan application approved.');
    }

    public function reject(Request $request, LoanApplication $application)
    {
        $data = $request->validate([
            'admin_note' => ['required', 'string', 'max:2000'],
        ]);

        $this->decide($application, LoanApplication::REJECTED, $request->user()->id, $data['admin_note']);

        return back()->with('success', 'Loan application cancelled and the reason was shared with the member.');
    }

    private function decide(LoanApplication $application, string $status, int $adminId, ?string $note): void
    {
        DB::transaction(function () use ($application, $status, $adminId, $note) {
            $lockedApplication = LoanApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            if ($lockedApplication->status !== LoanApplication::PENDING) {
                throw ValidationException::withMessages([
                    'status' => 'This loan application has already been processed.',
                ]);
            }

            $lockedApplication->update([
                'status' => $status,
                'reviewed_by' => $adminId,
                'reviewed_at' => now(),
                'admin_note' => $note,
            ]);
        });
    }
}
