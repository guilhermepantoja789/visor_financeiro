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
            ->whereBetween('date', [$startOfMonth, $endOfMonth])
            ->sum('amount');

        $monthlyExpense = $user->transactions()
            ->where('type', TransactionType::EXPENSE)
            ->whereBetween('date', [$startOfMonth, $endOfMonth])
            ->sum('amount');

        $monthlyBalance = $monthlyIncome - $monthlyExpense;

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
                ->whereBetween('date', [$start, $end])
                ->sum('amount');

            $chartExpense[] = (float) $user->transactions()
                ->where('type', TransactionType::EXPENSE)
                ->whereBetween('date', [$start, $end])
                ->sum('amount');
        }

        // ── Chart: Composição da carteira de investimentos ─────────

        $investmentsByCategory = $user->investments()
            ->active()
            ->get()
            ->groupBy(fn ($inv) => $inv->type->category())
            ->map(fn ($group) => round($group->sum('current_amount'), 2))
            ->sortByDesc(fn ($v) => $v);

        $invChartLabels = $investmentsByCategory->keys()->values()->toArray();
        $invChartValues = $investmentsByCategory->values()->toArray();
        $invChartColors = ['#6366f1', '#22c55e', '#f59e0b', '#ef4444', '#06b6d4', '#a855f7', '#ec4899', '#64748b'];

        return view('dashboard', compact(
            'totalBalance',
            'monthlyIncome',
            'monthlyExpense',
            'monthlyBalance',
            'openInvoices',
            'totalOpenInvoices',
            'expensesByCategory',
            'accounts',
            'recentTransactions',
            'budgets',
            'chartLabels',
            'chartIncome',
            'chartExpense',
            'invChartLabels',
            'invChartValues',
            'invChartColors',
        ));
    }
}
