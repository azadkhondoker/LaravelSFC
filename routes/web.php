<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\memberController;
use App\Http\Controllers\PostsController;
use App\Http\Controllers\InstallmentController;
use App\Http\Controllers\SavingsController;
use App\Http\Controllers\InvestmentController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\LandInvestmentController;
use App\Http\Controllers\OtherInvestmentController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FinancialEntryController;
use App\Http\Controllers\WithdrawalController;
use App\Http\Controllers\MemberPortalController;
use App\Http\Controllers\LoanApplicationController;
use App\Http\Controllers\ProfitController;


Route::get('member/login', [MemberPortalController::class, 'loginForm'])->name('member.login');
Route::post('member/login', [MemberPortalController::class, 'login'])
    ->middleware('throttle:5,1')
    ->name('member.login.submit');
Route::post('member/logout', [MemberPortalController::class, 'logout'])->name('member.logout');

Route::prefix('member')->name('member.')->middleware('member.auth')->group(function () {
    Route::get('/', [MemberPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('notices', [MemberPortalController::class, 'notices'])->name('notices');
    Route::get('members', [MemberPortalController::class, 'members'])->name('members');
    Route::get('withdrawals', [MemberPortalController::class, 'withdrawals'])->name('withdrawals');
    Route::post('withdrawals', [MemberPortalController::class, 'storeWithdrawal'])->name('withdrawals.store');
    Route::get('loan-applications', [MemberPortalController::class, 'loanApplications'])->name('loan-applications');
    Route::post('loan-applications', [MemberPortalController::class, 'storeLoanApplication'])->name('loan-applications.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
     Route::get('profits', [ProfitController::class, 'index'])->name('profits.index');
     Route::get('expenses', [ExpenseController::class, 'index'])->name('expenses.index');
     Route::post('expenses', [ExpenseController::class, 'store'])->name('expenses.store');
     Route::get('expenses/{expense}/edit', [ExpenseController::class, 'edit'])->name('expenses.edit');
     Route::put('expenses/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
     Route::delete('expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
     Route::get('expenses/{expense}/receipt', [ExpenseController::class, 'receipt'])->name('expenses.receipt');
     Route::get('members/deleted', [MemberController::class, 'deleted'])->name('members.deleted');
     Route::post('members/{member}/restore', [MemberController::class, 'restore'])->withTrashed()->name('members.restore');
     Route::resource('members', MemberController::class);
     Route::get('installments', [InstallmentController::class, 'index'])->name('installments.index');
     Route::post('members/{member}/installments', [InstallmentController::class, 'store'])->name('members.installments.store');
     Route::get('installment-payments/{installmentPayment}/receipt', [InstallmentController::class, 'receipt'])->name('installment-payments.receipt');
     Route::get('savings', [SavingsController::class, 'index'])->name('savings.index');
     Route::get('withdrawals', [WithdrawalController::class, 'index'])->name('withdrawals.index');
     Route::post('withdrawals', [WithdrawalController::class, 'store'])->name('withdrawals.store');
     Route::post('withdrawals/{withdrawal}/approve', [WithdrawalController::class, 'approve'])->name('withdrawals.approve');
     Route::post('withdrawals/{withdrawal}/reject', [WithdrawalController::class, 'reject'])->name('withdrawals.reject');
     Route::get('loan-applications', [LoanApplicationController::class, 'index'])->name('loan-applications.index');
     Route::post('loan-applications/{application}/approve', [LoanApplicationController::class, 'approve'])->name('loan-applications.approve');
     Route::post('loan-applications/{application}/reject', [LoanApplicationController::class, 'reject'])->name('loan-applications.reject');
     Route::resource('posts', PostsController::class);
     Route::get('investments', [InvestmentController::class, 'index'])->name('investments.index');
     Route::get('investments/financial-entries', [FinancialEntryController::class, 'index'])->name('investments.financial-entries.index');
     Route::post('investments/financial-entries', [FinancialEntryController::class, 'store'])->name('investments.financial-entries.store');
     Route::delete('investments/financial-entries/{entry}', [FinancialEntryController::class, 'destroy'])->name('investments.financial-entries.destroy');

     Route::get('investments/loans', [LoanController::class, 'index'])->name('investments.loans.index');
     Route::get('investments/loans/create', [LoanController::class, 'create'])->name('investments.loans.create');
     Route::post('investments/loans', [LoanController::class, 'store'])->name('investments.loans.store');
     Route::get('investments/loans/{loan}/edit', [LoanController::class, 'edit'])->name('investments.loans.edit');
     Route::put('investments/loans/{loan}', [LoanController::class, 'update'])->name('investments.loans.update');
     Route::delete('investments/loans/{loan}', [LoanController::class, 'destroy'])->name('investments.loans.destroy');
     Route::get('investments/loans/{loan}/schedule', [LoanController::class, 'show'])->name('investments.loans.schedule');
     Route::post('investments/loans/{loan}/schedule/{month}/pay', [LoanController::class, 'pay'])->name('investments.loans.pay');
     Route::get('investment-loan-payments/{payment}/receipt', [LoanController::class, 'receipt'])->name('investments.loans.receipt');
     Route::get('loan-collaterals/{collateral}/document', [LoanController::class, 'collateralDocument'])->name('investments.loans.collateral-document');

     Route::get('investments/clients', [LoanController::class, 'clients'])->name('investments.clients.index');
     Route::get('investments/clients/create', [LoanController::class, 'createClient'])->name('investments.clients.create');
     Route::post('investments/clients', [LoanController::class, 'storeClient'])->name('investments.clients.store');
     Route::get('investments/clients/{client}/edit', [LoanController::class, 'editClient'])->name('investments.clients.edit');
     Route::put('investments/clients/{client}', [LoanController::class, 'updateClient'])->name('investments.clients.update');
     Route::delete('investments/clients/{client}', [LoanController::class, 'destroyClient'])->name('investments.clients.destroy');

     Route::get('investments/land', [LandInvestmentController::class, 'index'])->name('investments.land.index');
     Route::get('investments/land/create', [LandInvestmentController::class, 'create'])->name('investments.land.create');
     Route::post('investments/land', [LandInvestmentController::class, 'store'])->name('investments.land.store');
     Route::get('investments/land/{land}/deed', [LandInvestmentController::class, 'deed'])->name('investments.land.deed');
     Route::get('investments/land/{land}/sell', [LandInvestmentController::class, 'sell'])->name('investments.land.sell');
     Route::post('investments/land/{land}/sales', [LandInvestmentController::class, 'storeSale'])->name('investments.land.sales.store');
     Route::get('land-sales/{sale}/deed', [LandInvestmentController::class, 'saleDeed'])->name('investments.land.sales.deed');
     Route::get('investments/land/{land}/edit', [LandInvestmentController::class, 'edit'])->name('investments.land.edit');
     Route::put('investments/land/{land}', [LandInvestmentController::class, 'update'])->name('investments.land.update');
     Route::delete('investments/land/{land}', [LandInvestmentController::class, 'destroy'])->name('investments.land.destroy');

     Route::get('investments/others', [OtherInvestmentController::class, 'index'])->name('investments.others.index');
     Route::get('investments/others/create', [OtherInvestmentController::class, 'create'])->name('investments.others.create');
     Route::post('investments/others', [OtherInvestmentController::class, 'store'])->name('investments.others.store');
     Route::get('other-investments/{other}/receipt', [OtherInvestmentController::class, 'receipt'])->name('investments.others.receipt');
     Route::get('investments/others/{other}/edit', [OtherInvestmentController::class, 'edit'])->name('investments.others.edit');
     Route::put('investments/others/{other}', [OtherInvestmentController::class, 'update'])->name('investments.others.update');
     Route::delete('investments/others/{other}', [OtherInvestmentController::class, 'destroy'])->name('investments.others.destroy');
});

Auth::routes();



