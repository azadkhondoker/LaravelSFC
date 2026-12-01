<?php

namespace App\Http\Controllers;

use App\Models\LoanApplication;
use App\Models\Member;
use App\Models\posts;
use App\Models\Withdrawal;
use App\Services\ProfitDistribution;
use App\Services\WithdrawService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MemberPortalController extends Controller
{
    public function loginForm(Request $request)
    {
        if ($request->session()->has('member_id')) {
            return redirect()->route('member.dashboard');
        }

        return view('member-portal.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'member_code' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:100'],
        ]);

        $member = Member::query()
            ->where('member_code', strtoupper(trim($data['member_code'])))
            ->whereRaw('LOWER(email) = ?', [strtolower(trim($data['email']))])
            ->where('status', 'active')
            ->first();

        if (!$member) {
            return back()
                ->withInput($request->only('member_code'))
                ->withErrors(['member_code' => 'The member ID and email do not match an active member.']);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put('member_id', $member->id);

        return redirect()->route('member.dashboard');
    }

    public function logout(Request $request)
    {
        $request->session()->forget('member_id');
        $request->session()->regenerateToken();

        return redirect()->route('member.login');
    }

    public function dashboard(
        Request $request,
        WithdrawService $withdrawService,
        ProfitDistribution $profitDistribution
    )
    {
        $member = $this->member($request);
        $validated = $request->validate([
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:'.now()->year],
        ]);
        $profitMonth = (int) ($validated['month'] ?? now()->month);
        $profitYear = (int) ($validated['year'] ?? now()->year);
        $monthStart = CarbonImmutable::create($profitYear, $profitMonth, 1)->startOfDay();
        $yearStart = CarbonImmutable::create($profitYear, 1, 1)->startOfDay();
        $monthlyProfitDistribution = $profitDistribution->calculate($monthStart, $monthStart->endOfMonth());
        $yearlyProfitDistribution = $profitDistribution->calculate($yearStart, $yearStart->endOfYear());

        return view('member-portal.dashboard', [
            'member' => $member,
            'profitMonth' => $profitMonth,
            'profitYear' => $profitYear,
            'monthlyProfitDistribution' => $monthlyProfitDistribution,
            'yearlyProfitDistribution' => $yearlyProfitDistribution,
            'monthlyMemberShare' => collect($monthlyProfitDistribution['members'])->firstWhere('member_id', $member->id),
            'yearlyMemberShare' => collect($yearlyProfitDistribution['members'])->firstWhere('member_id', $member->id),
            'totalDeposited' => $member->installments()->sum('amount'),
            'currentSavings' => $withdrawService->balance($member->id),
            'availableSavings' => $withdrawService->available($member->id),
            'pendingWithdrawals' => $member->withdrawals()->where('status', Withdrawal::PENDING)->count(),
            'recentPosts' => posts::query()->orderByDesc('post_date')->orderByDesc('created_at')->take(5)->get(),
            'recentWithdrawals' => $member->withdrawals()->latest()->take(5)->get(),
            'recentApplications' => LoanApplication::where('member_id', $member->id)->latest()->take(5)->get(),
        ]);
    }

    public function notices()
    {
        $posts = posts::query()
            ->orderByDesc('post_date')
            ->orderByDesc('created_at')
            ->paginate(10);

        return view('member-portal.notices', compact('posts'));
    }

    public function members()
    {
        $members = Member::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->paginate(15);

        return view('member-portal.members', compact('members'));
    }

    public function withdrawals(Request $request, WithdrawService $withdrawService)
    {
        $member = $this->member($request);
        $withdrawals = $member->withdrawals()->latest()->paginate(10);
        $availableSavings = $withdrawService->available($member->id);

        return view('member-portal.withdrawals', compact('member', 'withdrawals', 'availableSavings'));
    }

    public function storeWithdrawal(Request $request, WithdrawService $withdrawService)
    {
        $member = $this->member($request);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:999999999999.99'],
            'withdrawal_date' => ['required', 'date', 'after_or_equal:today'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $withdrawService->request(
            $member,
            (string) $data['amount'],
            $data['withdrawal_date'],
            $data['reason'] ?? null,
        );

        return redirect()->route('member.withdrawals')
            ->with('success', 'Withdrawal request sent to the admin for approval.');
    }

    public function loanApplications(Request $request)
    {
        $member = $this->member($request);
        $applications = LoanApplication::where('member_id', $member->id)->latest()->paginate(10);

        return view('member-portal.loan-applications', compact('applications'));
    }

    public function storeLoanApplication(Request $request)
    {
        $member = $this->member($request);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'duration_months' => ['required', 'integer', 'min:1', 'max:6000'],
            'purpose' => ['required', 'string', 'max:2000'],
        ]);

        LoanApplication::create([
            'member_id' => $member->id,
            'amount' => $data['amount'],
            'duration_months' => $data['duration_months'],
            'purpose' => $data['purpose'],
            'status' => LoanApplication::PENDING,
        ]);

        return redirect()->route('member.loan-applications')
            ->with('success', 'Loan application sent to the admin for review.');
    }

    private function member(Request $request): Member
    {
        return $request->attributes->get('member');
    }
}
