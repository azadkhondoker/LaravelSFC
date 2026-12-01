<?php

namespace Tests\Feature;

use App\Models\FinancialEntry;
use App\Models\LandInvestment;
use App\Models\Loan;
use App\Models\LoanPayment;
use App\Models\Member;
use App\Models\User;
use App\Models\Withdrawal;
use App\Services\ProfitDistribution;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfitDistributionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_report_calculates_monthly_and_yearly_member_shares_from_net_profit(): void
    {
        $this->travelTo(now()->setDate(2026, 6, 15));
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('admin');
        $this->actingAs($user);

        $firstMember = $this->createMember('First member', 'first@example.com');
        $secondMember = $this->createMember('Second member', 'second@example.com');
        $firstMember->installments()->create([
            'amount' => '300.00',
            'paid_at' => '2026-05-30',
            'fine_amount' => '5.00',
        ]);
        $secondMember->installments()->create([
            'amount' => '100.00',
            'paid_at' => '2026-06-02',
        ]);
        Withdrawal::create([
            'transaction_id' => 'PROFIT-WITHDRAW-001',
            'member_id' => $secondMember->id,
            'amount' => '50.00',
            'withdrawal_date' => '2026-06-10',
            'status' => Withdrawal::APPROVED,
        ]);

        FinancialEntry::create([
            'entry_type' => 'profit',
            'amount' => '100.00',
            'entry_date' => '2026-06-05',
            'note' => 'Business income',
        ]);
        FinancialEntry::create([
            'entry_type' => 'fine',
            'amount' => '10.00',
            'entry_date' => '2026-06-06',
            'note' => 'Member fine',
        ]);
        FinancialEntry::create([
            'entry_type' => 'expense',
            'amount' => '20.00',
            'entry_date' => '2026-06-07',
            'note' => 'Office expense',
        ]);
        FinancialEntry::create([
            'entry_type' => 'loss',
            'amount' => '10.00',
            'entry_date' => '2026-06-08',
            'note' => 'Investment loss',
        ]);
        FinancialEntry::create([
            'entry_type' => 'profit',
            'amount' => '70.00',
            'entry_date' => '2026-05-15',
            'note' => 'Earlier profit',
        ]);
        $loan = Loan::create([
            'member_id' => $firstMember->id,
            'amount' => '500.00',
            'interest_rate' => '10',
            'duration_months' => 6,
            'start_date' => '2026-01-01',
        ]);
        LoanPayment::create([
            'loan_id' => $loan->id,
            'month_number' => 1,
            'due_date' => '2026-06-09',
            'principal' => '100.00',
            'interest' => '50.00',
            'total_amount' => '150.00',
            'paid_at' => '2026-06-09',
            'receipt_no' => 'PROFIT-LOAN-001',
        ]);
        $land = LandInvestment::create([
            'name' => 'Profit test land',
            'purchase_price' => '100.00',
            'area' => '1.000',
            'area_unit' => 'decimal',
            'purchased_at' => '2026-01-01',
        ]);
        $land->sales()->create([
            'area_sold' => '0.500',
            'sale_price' => '75.00',
            'buyer_name' => 'Profit test buyer',
            'sold_at' => '2026-06-11',
        ]);

        $this->get(route('profits.index', ['month' => 6, 'year' => 2026]))
            ->assertOk()
            ->assertSee('June 2026 distribution')
            ->assertSee('2026 yearly distribution')
            ->assertSee('185.00')
            ->assertSee('230.00')
            ->assertSee('38.75')
            ->assertSee('7.75')
            ->assertSee('108.50')
            ->assertSee('93.00')
            ->assertSee('15.50')
            ->assertSee('25.00')
            ->assertSee('300.00')
            ->assertSee('50.00')
            ->assertSee($firstMember->member_code)
            ->assertSee($secondMember->member_code);
    }

    public function test_member_dashboard_shows_only_the_members_own_profit_share_and_full_calculation(): void
    {
        $this->travelTo(now()->setDate(2026, 6, 15));
        $member = $this->createMember('Portal profit member', 'portal-profit@example.com');
        $otherMember = $this->createMember('Other profit member', 'other-profit@example.com');
        $member->installments()->create([
            'amount' => '300.00',
            'paid_at' => '2026-06-02',
        ]);
        $otherMember->installments()->create([
            'amount' => '100.00',
            'paid_at' => '2026-06-02',
        ]);
        FinancialEntry::create([
            'entry_type' => 'profit',
            'amount' => '100.00',
            'entry_date' => '2026-06-05',
            'note' => 'Business income',
        ]);

        $this->withSession(['member_id' => $member->id])
            ->get(route('member.dashboard', ['month' => 6, 'year' => 2026]))
            ->assertOk()
            ->assertSee('Your profit distribution')
            ->assertSee('June 2026 monthly calculation')
            ->assertSee('2026 yearly calculation')
            ->assertSee('100.00')
            ->assertSee('75.0000%')
            ->assertSee('52.50')
            ->assertDontSee($otherMember->name)
            ->assertDontSee($otherMember->email);
    }

    public function test_loss_exceeding_income_does_not_create_negative_reserves_or_member_payouts(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('admin');
        $this->actingAs($user);
        $member = $this->createMember('Capital member', 'capital@example.com');
        $member->installments()->create([
            'amount' => '100.00',
            'paid_at' => now()->toDateString(),
        ]);
        FinancialEntry::create([
            'entry_type' => 'loss',
            'amount' => '25.00',
            'entry_date' => now()->toDateString(),
            'note' => 'Loss exceeds income',
        ]);

        $this->get(route('profits.index'))
            ->assertOk()
            ->assertSee('-25.00')
            ->assertSee('0.00');
    }

    public function test_member_share_rounding_allocates_every_cent_deterministically(): void
    {
        $firstMember = $this->createMember('First cent member', 'first-cent@example.com');
        $secondMember = $this->createMember('Second cent member', 'second-cent@example.com');
        foreach ([$firstMember, $secondMember] as $member) {
            $member->installments()->create([
                'amount' => '1.00',
                'paid_at' => now()->toDateString(),
            ]);
        }
        FinancialEntry::create([
            'entry_type' => 'profit',
            'amount' => '0.01',
            'entry_date' => now()->toDateString(),
            'note' => 'One cent profit',
        ]);

        $start = CarbonImmutable::now()->startOfYear();
        $report = app(ProfitDistribution::class)->calculate($start, $start->endOfYear());

        $this->assertSame(1, $report['member_pool']);
        $this->assertSame(1, array_sum(array_column($report['members'], 'share')));
        $this->assertSame(1, $report['members'][0]['share']);
        $this->assertSame(0, $report['members'][1]['share']);
    }

    private function createMember(string $name, string $email): Member
    {
        return Member::create([
            'name' => $name,
            'email' => $email,
            'gender' => 0,
            'joining_date' => '2026-01-01',
            'installment_amount' => '100.00',
            'status' => 'active',
        ]);
    }
}
