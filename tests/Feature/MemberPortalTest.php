<?php

namespace Tests\Feature;

use App\Models\LoanApplication;
use App\Models\Member;
use App\Models\User;
use App\Models\Withdrawal;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_sign_in_view_public_portal_pages_and_submit_personal_requests_only(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);

        $member = $this->createMember('Portal Member', 'portal@example.com');
        $otherMember = $this->createMember('Other Member', 'other@example.com');
        $member->installments()->create([
            'amount' => '500.00',
            'paid_at' => now()->toDateString(),
        ]);

        $this->get(route('member.login'))->assertOk()->assertSee('Member ID')->assertSee('Gmail address');
        $this->post(route('member.login.submit'), [
            'member_code' => strtolower($member->member_code),
            'email' => strtoupper($member->email),
        ])->assertRedirect(route('member.dashboard'));

        $this->get(route('member.dashboard'))
            ->assertOk()
            ->assertSee($member->name)
            ->assertSee('Current savings')
            ->assertDontSee($otherMember->email);

        $this->get(route('member.members'))
            ->assertOk()
            ->assertSee($member->name)
            ->assertSee($otherMember->name)
            ->assertDontSee($member->email)
            ->assertDontSee($otherMember->email);
        $this->get(route('members.index'))->assertRedirect(route('login'));

        $this->post(route('member.withdrawals.store'), [
            'member_id' => $otherMember->id,
            'amount' => '100.00',
            'withdrawal_date' => now()->toDateString(),
            'reason' => 'Personal need',
        ])->assertRedirect(route('member.withdrawals'));

        $withdrawal = Withdrawal::firstOrFail();
        $this->assertSame($member->id, $withdrawal->member_id);
        $this->assertSame(Withdrawal::PENDING, $withdrawal->status);

        $this->post(route('member.loan-applications.store'), [
            'member_id' => $otherMember->id,
            'amount' => '250.00',
            'duration_months' => 12,
            'purpose' => 'Education expenses',
        ])->assertRedirect(route('member.loan-applications'));

        $application = LoanApplication::firstOrFail();
        $this->assertSame($member->id, $application->member_id);
        $this->assertSame(LoanApplication::PENDING, $application->status);
    }

    public function test_admin_cancellation_reason_is_required_and_displayed_to_the_member(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $member = $this->createMember('Request Member', 'request@example.com');
        $member->installments()->create([
            'amount' => '500.00',
            'paid_at' => now()->toDateString(),
        ]);

        $this->post(route('member.login.submit'), [
            'member_code' => $member->member_code,
            'email' => $member->email,
        ])->assertRedirect(route('member.dashboard'));

        $this->post(route('member.withdrawals.store'), [
            'amount' => '100.00',
            'withdrawal_date' => now()->toDateString(),
        ])->assertRedirect(route('member.withdrawals'));
        $withdrawal = Withdrawal::firstOrFail();

        $application = LoanApplication::create([
            'member_id' => $member->id,
            'amount' => '250.00',
            'duration_months' => 12,
            'purpose' => 'Tuition',
        ]);

        $this->actingAs($admin)
            ->get(route('loan-applications.index'))
            ->assertOk()
            ->assertSee('Loan applications')
            ->assertSee('Tuition');

        $this->from(route('withdrawals.index'))
            ->post(route('withdrawals.reject', $withdrawal), [])
            ->assertRedirect(route('withdrawals.index'))
            ->assertSessionHasErrors('admin_note');

        $this->post(route('withdrawals.reject', $withdrawal), [
            'admin_note' => 'Insufficient supporting documents',
        ])->assertRedirect();
        $this->post(route('loan-applications.reject', $application), [
            'admin_note' => 'Please provide a guarantor',
        ])->assertRedirect();

        $approvedApplication = LoanApplication::create([
            'member_id' => $member->id,
            'amount' => '300.00',
            'duration_months' => 18,
            'purpose' => 'Home repair',
        ]);
        $this->post(route('loan-applications.approve', $approvedApplication), [
            'admin_note' => 'Approved for review of terms',
        ])->assertRedirect();

        $this->assertSame(Withdrawal::REJECTED, $withdrawal->fresh()->status);
        $this->assertSame(LoanApplication::REJECTED, $application->fresh()->status);
        $this->assertSame('Please provide a guarantor', $application->fresh()->admin_note);
        $this->assertSame(LoanApplication::APPROVED, $approvedApplication->fresh()->status);

        $this->get(route('member.withdrawals'))
            ->assertOk()
            ->assertSee('Insufficient supporting documents');
        $this->get(route('member.loan-applications'))
            ->assertOk()
            ->assertSee('Please provide a guarantor');
    }

    public function test_inactive_member_cannot_sign_in_or_keep_using_an_existing_portal_session(): void
    {
        $member = $this->createMember('Inactive Member', 'inactive-member@example.com', 'inactive');

        $this->post(route('member.login.submit'), [
            'member_code' => $member->member_code,
            'email' => $member->email,
        ])->assertSessionHasErrors('member_code');

        $this->withSession(['member_id' => $member->id])
            ->get(route('member.dashboard'))
            ->assertRedirect(route('member.login'));
    }

    private function createMember(string $name, string $email, string $status = 'active'): Member
    {
        return Member::create([
            'name' => $name,
            'email' => $email,
            'gender' => 0,
            'joining_date' => now()->toDateString(),
            'installment_amount' => '100.00',
            'status' => $status,
        ]);
    }
}
