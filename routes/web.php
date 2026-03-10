<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CreditCardController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GoalController;
use App\Http\Controllers\InvestmentController;
use App\Http\Controllers\InvestmentMovementController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecurringTransactionController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::resource('accounts', AccountController::class)->except(['show']);
    Route::resource('categories', CategoryController::class)->except(['show']);
    Route::resource('credit-cards', CreditCardController::class);
    Route::post('credit-cards/invoices/{invoice}/pay', [CreditCardController::class, 'payInvoice'])->name('credit-cards.invoices.pay');
    Route::patch('credit-cards/invoices/{invoice}/dates', [CreditCardController::class, 'updateInvoiceDates'])->name('credit-cards.invoices.dates');
    Route::resource('transactions', TransactionController::class)->except(['show']);
    Route::post('transactions/bulk-delete', [TransactionController::class, 'bulkDestroy'])->name('transactions.bulk-delete');
    Route::post('transactions/bulk-categorize', [TransactionController::class, 'bulkCategorize'])->name('transactions.bulk-categorize');
    Route::resource('recurring-transactions', RecurringTransactionController::class)->parameters(['recurring-transactions' => 'recurring_transaction']);

    // Installment group actions
    Route::get('transactions/installments/{groupId}', [TransactionController::class, 'showGroup'])
        ->name('transactions.installments.show');
    Route::put('transactions/installments/{groupId}', [TransactionController::class, 'updateGroup'])
        ->name('transactions.installments.update');
    Route::delete('transactions/installments/{groupId}', [TransactionController::class, 'destroyGroup'])
        ->name('transactions.installments.destroy');
    Route::post('investments/update-yields', [InvestmentController::class, 'updateYields'])
        ->name('investments.update-yields');
    Route::resource('investments', InvestmentController::class);
    Route::resource('goals', GoalController::class);
    Route::post('goals/{goal}/deposit', [GoalController::class, 'deposit'])->name('goals.deposit');
    Route::post('goals/{goal}/withdraw', [GoalController::class, 'withdraw'])->name('goals.withdraw');
    Route::resource('budgets', BudgetController::class)->except(['show']);
    Route::post('budgets/copy', [BudgetController::class, 'copy'])->name('budgets.copy');

    // Nested investment movements
    Route::post('investments/{investment}/movements', [InvestmentMovementController::class, 'store'])
        ->name('investments.movements.store');
    Route::delete('investments/{investment}/movements/{movement}', [InvestmentMovementController::class, 'destroy'])
        ->name('investments.movements.destroy');
    Route::post('investments/{investment}/import-snapshot', [InvestmentController::class, 'importSnapshot'])
        ->name('investments.import-snapshot');
    Route::post('investments/import-bulk-snapshot', [InvestmentController::class, 'importBulkSnapshot'])
        ->name('investments.import-bulk-snapshot');
});

require __DIR__.'/auth.php';
