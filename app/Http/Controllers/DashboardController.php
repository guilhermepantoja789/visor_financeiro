<?php

namespace App\Http\Controllers;

use App\Enums\TransactionType;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $now = Carbon::now();
        $startOfMonth = $now->copy()->startOfMonth();
        $endOfMonth = $now->copy()->endOfMonth();

        // ── KPIs ───────────────────────────────────────────────────

        $totalBalance = $user->accounts()->active()->sum('current_balance');

        $monthlyIncome = $user->transactions()
            ->where('type', TransactionType::INCOME)
            ->notTransfer()
            ->whereBetween('date', [$startOfMonth, $endOfMonth])
            ->sum('amount');

        $monthlyExpense = $user->transactions()
            ->where('type', TransactionType::EXPENSE)
            ->notTransfer()
            ->whereBetween('date', [$startOfMonth, $endOfMonth])
            ->sum('amount');

        $monthlyBalance = $monthlyIncome - $monthlyExpense;

        // Previous month for trend comparison
        $prevStart = $now->copy()->subMonth()->startOfMonth();
        $prevEnd = $now->copy()->subMonth()->endOfMonth();

        $prevMonthIncome = $user->transactions()
            ->where('type', TransactionType::INCOME)
            ->notTransfer()
            ->whereBetween('date', [$prevStart, $prevEnd])
            ->sum('amount');

        $prevMonthExpense = $user->transactions()
            ->where('type', TransactionType::EXPENSE)
            ->notTransfer()
            ->whereBetween('date', [$prevStart, $prevEnd])
            ->sum('amount');

        // ── Faturas abertas ────────────────────────────────────────

        $openInvoices = $user->creditCards()
            ->active()
            ->with(['invoices' => function ($q) {
                $q->whereIn('status', ['open', 'closed', 'overdue'])
                  ->orderBy('due_date');
            }])
            ->get()
            ->flatMap(function ($card) {
                return $card->invoices->map(function ($invoice) use ($card) {
                    $invoice->card_name = $card->name;
                    $invoice->card_color = $card->color;
                    return $invoice;
                });
            });

        $totalOpenInvoices = $openInvoices->sum('total_amount');

        // ── Despesas por categoria (mês atual) ─────────────────────

        $expensesByCategory = $user->transactions()
            ->where('type', TransactionType::EXPENSE)
            ->notTransfer()
            ->whereBetween('date', [$startOfMonth, $endOfMonth])
            ->whereNotNull('category_id')
            ->with('category')
            ->get()
            ->groupBy('category_id')
            ->map(function ($group) {
                $category = $group->first()->category;
                return [
                    'name' => $category->name,
                    'color' => $category->color ?? '#6b7280',
                    'total' => $group->sum('amount'),
                ];
            })
            ->sortByDesc('total')
            ->values();

        // ── Contas ─────────────────────────────────────────────────

        $accounts = $user->accounts()->active()->orderBy('name')->get();

        // ── Últimas transações ─────────────────────────────────────

        $recentTransactions = $user->transactions()
            ->with(['account', 'category', 'creditCardInvoice.creditCard'])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        // ── Orçamentos do mês ──────────────────────────────────────

        $budgets = $user->budgets()
            ->with('category')
            ->where('year', $now->year)
            ->where('month', $now->month)
            ->active()
            ->get()
            ->map(function ($budget) {
                $budget->spent = $budget->spentAmount();
                $budget->percentage = $budget->usagePercentage();
                return $budget;
            });

        // ── Chart: Receitas vs Despesas (últimos 6 meses) ──────────

        $chartLabels = [];
        $chartIncome = [];
        $chartExpense = [];
        $monthNames = ['Jan','Fev','Mar','Abr','Mai','Jun','Jul','Ago','Set','Out','Nov','Dez'];

        for ($i = 5; $i >= 0; $i--) {
            $date = $now->copy()->subMonths($i);
            $start = $date->copy()->startOfMonth();
            $end = $date->copy()->endOfMonth();

            $chartLabels[] = $monthNames[$date->month - 1] . '/' . $date->format('y');

            $chartIncome[] = (float) $user->transactions()
                ->where('type', TransactionType::INCOME)
                ->notTransfer()
                ->whereBetween('date', [$start, $end])
                ->sum('amount');

            $chartExpense[] = (float) $user->transactions()
                ->where('type', TransactionType::EXPENSE)
                ->notTransfer()
                ->whereBetween('date', [$start, $end])
                ->sum('amount');
        }

        // ── Chart: Evolução do Saldo Diário (Mês Atual) ────────────

        $dailyBalances = [];
        $runningBalance = $totalBalance;
        
        $transactionsThisMonth = $user->transactions()
            ->notTransfer()
            ->whereBetween('date', [$startOfMonth, $endOfMonth])
            ->orderBy('date')
            ->get();
            
        $dailyTransactions = $transactionsThisMonth->groupBy(fn($t) => $t->date->format('Y-m-d'));
        
        for ($i = 1; $i <= $endOfMonth->day; $i++) {
            $dateStr = $endOfMonth->copy()->setDay($i)->format('Y-m-d');
            $dailyBalances[$dateStr] = null;
        }

        $todayStr = $now->format('Y-m-d');

        $tempBalance = $totalBalance;
        for ($i = $now->day; $i >= 1; $i--) {
            $dateStr = $now->copy()->setDay($i)->format('Y-m-d');
            
            if (isset($dailyTransactions[$dateStr])) {
                foreach ($dailyTransactions[$dateStr] as $t) {
                    if ($t->isIncome()) {
                        $tempBalance -= $t->amount;
                    } else {
                        $tempBalance += $t->amount;
                    }
                }
            }
            $prevDateStr = $now->copy()->setDay($i)->subDay()->format('Y-m-d');
            if (isset($dailyBalances[$prevDateStr])) {
                $dailyBalances[$prevDateStr] = $tempBalance;
            }
        }

        $tempBalance = $totalBalance;
        for ($i = $now->day; $i <= $endOfMonth->day; $i++) {
            $dateStr = $now->copy()->setDay($i)->format('Y-m-d');
            
            if ($i == $now->day) {
                 $dailyBalances[$dateStr] = $tempBalance;
                 continue;
            }
            
            if (isset($dailyTransactions[$dateStr])) {
                foreach ($dailyTransactions[$dateStr] as $t) {
                    if ($t->isIncome()) {
                        $tempBalance += $t->amount;
                    } else {
                        $tempBalance -= $t->amount;
                    }
                }
            }
            $dailyBalances[$dateStr] = $tempBalance;
        }

        $cashFlowLabels = array_keys($dailyBalances);
        $cashFlowLabelsFormatted = array_map(fn($d) => \Carbon\Carbon::parse($d)->format('d'), $cashFlowLabels);
        $cashFlowData = array_values($dailyBalances);
        $todayIndex = array_search($now->format('Y-m-d'), $cashFlowLabels);

        // ══════════════════════════════════════════════════════════════
        // ── INVESTIMENTOS ─────────────────────────────────────────────
        // ══════════════════════════════════════════════════════════════

        $investments = $user->investments()->active()->get();

        // ── Investment summary KPIs (compact card on dashboard) ──

        $invTotalInvested = $investments->sum('invested_amount');
        $invTotalCurrent = $investments->sum('current_amount');
        $invTotalProfit = $invTotalCurrent - $invTotalInvested;
        $invProfitPct = $invTotalInvested > 0
            ? (($invTotalCurrent - $invTotalInvested) / $invTotalInvested) * 100
            : 0;

        return view('dashboard', compact(
            'totalBalance',
            'monthlyIncome',
            'monthlyExpense',
            'monthlyBalance',
            'prevMonthIncome',
            'prevMonthExpense',
            'openInvoices',
            'totalOpenInvoices',
            'expensesByCategory',
            'accounts',
            'recentTransactions',
            'budgets',
            'chartLabels',
            'chartIncome',
            'chartExpense',
            'cashFlowLabelsFormatted',
            'cashFlowData',
            'todayIndex',
            // Investment summary
            'invTotalInvested',
            'invTotalCurrent',
            'invTotalProfit',
            'invProfitPct',
        ));
    }
}
