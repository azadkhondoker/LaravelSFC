<?php

namespace Tests\Feature;

use App\Models\FinancialEntry;
use App\Models\Member;
use App\Models\User;
use App\Services\FinancialSummary;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FinancialEntryTest extends TestCase
{
    use RefreshDatabase;

    public function test_expenses_can_be_created_edited_and_deleted_with_totals_and_receipts_updated(): void
    {
        Storage::fake('local');
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('admin');
        $this->actingAs($user);

        $member = Member::create([
            'name' => 'Expense test member',
            'email' => 'expense-member@example.com',
            'gender' => 0,
            'joining_date' => '2026-01-01',
            'installment_amount' => '100.00',
            'status' => 'active',
        ]);
        $member->installments()->create([
            'amount' => '100.00',
            'deposit_date' => '2026-01-01',
            'paid_at' => '2026-01-01',
        ]);

        $this->get(route('expenses.index'))
            ->assertOk()
            ->assertSee('<a href="'.route('expenses.index').'">', false)
            ->assertDontSee('name="entry_type"', false)
            ->assertDontSee('name="member_id"', false);

        $this->post(route('expenses.store'), [
            'amount' => '42.50',
            'entry_date' => now()->toDateString(),
            'note' => 'Office supplies',
            'receipt' => UploadedFile::fake()->create('receipt.pdf', 5, 'application/pdf'),
        ])->assertRedirect(route('expenses.index'));

        $expense = FinancialEntry::firstOrFail();
        $this->assertSame('Office supplies', $expense->note);
        $this->assertSame('expense', $expense->entry_type);
        $this->assertNull($expense->member_id);
        $this->assertSame(5750, app(FinancialSummary::class)->totals()['total']);
        Storage::disk('local')->assertExists($expense->receipt_path);

        $this->get(route('expenses.index'))
            ->assertOk()
            ->assertSee('Office supplies')
            ->assertSee(route('expenses.receipt', $expense))
            ->assertSee(route('expenses.edit', $expense));
        $this->get(route('investments.financial-entries.index'))
            ->assertOk()
            ->assertDontSee('Office supplies')
            ->assertDontSee('Add financial entry')
            ->assertDontSee('name="entry_type"', false)
            ->assertDontSee('name="member_id"', false);

        $this->get(route('expenses.edit', $expense))
            ->assertOk()
            ->assertDontSee('name="entry_type"', false)
            ->assertDontSee('name="member_id"', false);
        $this->put(route('expenses.update', $expense), [
            'amount' => '35.25',
            'entry_date' => now()->toDateString(),
            'note' => 'Updated office supplies',
        ])->assertRedirect(route('expenses.index'));
        $expense->refresh();
        $this->assertSame('35.25', $expense->amount);
        $this->assertSame('Updated office supplies', $expense->note);
        $this->assertSame(6475, app(FinancialSummary::class)->totals()['total']);
        Storage::disk('local')->assertExists($expense->receipt_path);

        $this->get(route('expenses.receipt', $expense))
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=receipt.pdf');

        $this->delete(route('expenses.destroy', $expense))
            ->assertRedirect(route('expenses.index'));
        Storage::disk('local')->assertMissing($expense->receipt_path);
        $this->assertSame(10000, app(FinancialSummary::class)->totals()['total']);
    }

    public function test_financial_entry_form_cannot_create_expenses(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('admin');
        $this->actingAs($user);

        $this->get(route('investments.financial-entries.index', ['type' => 'expense']))
            ->assertRedirect(route('expenses.index'));

        $this->post(route('investments.financial-entries.store'), [
            'entry_type' => 'expense',
            'amount' => '10.00',
            'entry_date' => '2026-01-02',
            'note' => 'Office supplies',
        ])->assertSessionHasErrors('entry_type');

        $this->assertDatabaseCount('financial_entries', 0);
    }
}
