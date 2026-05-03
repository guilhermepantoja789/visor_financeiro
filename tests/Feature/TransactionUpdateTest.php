<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\CreditCard;
use App\Models\Transaction;
use App\Models\User;
use App\Enums\TransactionType;
use App\Enums\AccountType;
use App\Enums\CreditCardFlag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_switch_transaction_from_credit_card_to_account()
    {
        $user = User::factory()->create();
        $account = Account::create([
            'user_id' => $user->id,
            'name' => 'Main Account',
            'type' => AccountType::CHECKING,
            'initial_balance' => 1000,
            'current_balance' => 1000,
            'is_active' => true,
        ]);

        $creditCard = CreditCard::create([
            'user_id' => $user->id,
            'name' => 'Visa Gold',
            'flag' => CreditCardFlag::VISA,
            'closing_day' => 10,
            'due_day' => 20,
            'credit_limit' => 5000,
            'is_active' => true,
        ]);

        // Creating an invoice manually since resolveInvoice is private in Controller
        // Actually, we can just let the controller create it during the first store,
        // but for this test we'll simulate an existing transaction.
        
        $invoice = $creditCard->invoices()->create([
            'reference_date' => now()->startOfMonth()->toDateString(),
            'closing_date' => now()->startOfMonth()->day(10)->toDateString(),
            'due_date' => now()->startOfMonth()->day(20)->toDateString(),
            'total_amount' => 100,
            'paid_amount' => 0,
            'status' => 'open',
        ]);

        $transaction = Transaction::create([
            'user_id' => $user->id,
            'credit_card_invoice_id' => $invoice->id,
            'type' => TransactionType::EXPENSE,
            'description' => 'Test Transaction',
            'amount' => 100,
            'date' => now()->toDateString(),
        ]);

        $this->actingAs($user);

        $response = $this->put(route('transactions.update', $transaction), [
            'type' => TransactionType::EXPENSE->value,
            'description' => 'Updated Transaction',
            'amount' => 100,
            'date' => now()->toDateString(),
            'payment_method' => 'account',
            'account_id' => $account->id,
        ]);

        $response->assertRedirect(route('transactions.index'));
        
        $transaction->refresh();
        
        $this->assertEquals('Updated Transaction', $transaction->description);
        $this->assertEquals($account->id, $transaction->account_id);
        $this->assertNull($transaction->credit_card_invoice_id);
    }

    public function test_retains_credit_card_if_payment_method_is_credit_card()
    {
        $user = User::factory()->create();
        $creditCard = CreditCard::create([
            'user_id' => $user->id,
            'name' => 'Visa Gold',
            'flag' => CreditCardFlag::VISA,
            'closing_day' => 10,
            'due_day' => 20,
            'credit_limit' => 5000,
            'is_active' => true,
        ]);

        $testDate = '2026-03-05'; // Before closing day (10)

        $invoice = $creditCard->invoices()->create([
            'reference_date' => '2026-03-01',
            'closing_date' => '2026-03-10',
            'due_date' => '2026-03-20',
            'total_amount' => 100,
            'paid_amount' => 0,
            'status' => 'open',
        ]);

        $transaction = Transaction::create([
            'user_id' => $user->id,
            'credit_card_invoice_id' => $invoice->id,
            'type' => TransactionType::EXPENSE,
            'description' => 'Test Transaction',
            'amount' => 100,
            'date' => $testDate,
        ]);

        $this->actingAs($user);

        $response = $this->put(route('transactions.update', $transaction), [
            'type' => TransactionType::EXPENSE->value,
            'description' => 'Updated Credit Transaction',
            'amount' => 100,
            'date' => $testDate,
            'payment_method' => 'credit_card',
            'credit_card_id' => $creditCard->id,
        ]);

        $response->assertRedirect(route('transactions.index'));
        
        $transaction->refresh();
        
        $this->assertEquals('Updated Credit Transaction', $transaction->description);
        $this->assertEquals($invoice->id, $transaction->credit_card_invoice_id);
        $this->assertNull($transaction->account_id);
    }
}
