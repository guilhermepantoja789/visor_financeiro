<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Dashboard</h2>
    </x-slot>

    <style>
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: translateY(0); } }
        .animate-card { animation: fadeInUp .5s ease-out both; }
        .animate-card:nth-child(2) { animation-delay: .07s; }
        .animate-card:nth-child(3) { animation-delay: .14s; }
        .animate-card:nth-child(4) { animation-delay: .21s; }
        .kpi-card { transition: transform .2s, box-shadow .2s; }
        .kpi-card:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(0,0,0,.1); }
        .dark .kpi-card:hover { box-shadow: 0 8px 25px rgba(0,0,0,.3); }
    </style>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- ── KPI Cards ──────────────────────────────────────── --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                {{-- Saldo Total --}}
                <div class="kpi-card animate-card bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Saldo Total</p>
                            <p class="text-2xl font-bold mt-1 {{ $totalBalance >= 0 ? 'text-gray-900 dark:text-white' : 'text-red-600 dark:text-red-400' }}">
                                R$ {{ number_format($totalBalance, 2, ',', '.') }}
                            </p>
                        </div>
                        <div class="p-3 rounded-full bg-indigo-100 dark:bg-indigo-900/50">
                            <svg class="w-6 h-6 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z"/></svg>
                        </div>
                    </div>
                </div>

                {{-- Receitas do Mês --}}
                <div class="kpi-card animate-card bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Receitas do Mês</p>
                            <p class="text-2xl font-bold mt-1 text-green-600 dark:text-green-400">
                                R$ {{ number_format($monthlyIncome, 2, ',', '.') }}
                            </p>
                            @php $incTrend = $prevMonthIncome > 0 ? (($monthlyIncome - $prevMonthIncome) / $prevMonthIncome) * 100 : 0; @endphp
                            @if($prevMonthIncome > 0)
                                <p class="text-xs mt-1 {{ $incTrend >= 0 ? 'text-green-500' : 'text-red-500' }}">
                                    {{ $incTrend >= 0 ? '▲' : '▼' }} {{ number_format(abs($incTrend), 1) }}% vs mês anterior
                                </p>
                            @endif
                        </div>
                        <div class="p-3 rounded-full bg-green-100 dark:bg-green-900/50">
                            <svg class="w-6 h-6 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19.5v-15m0 0l-6.75 6.75M12 4.5l6.75 6.75"/></svg>
                        </div>
                    </div>
                </div>

                {{-- Despesas do Mês --}}
                <div class="kpi-card animate-card bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Despesas do Mês</p>
                            <p class="text-2xl font-bold mt-1 text-red-600 dark:text-red-400">
                                R$ {{ number_format($monthlyExpense, 2, ',', '.') }}
                            </p>
                            @php $expTrend = $prevMonthExpense > 0 ? (($monthlyExpense - $prevMonthExpense) / $prevMonthExpense) * 100 : 0; @endphp
                            @if($prevMonthExpense > 0)
                                <p class="text-xs mt-1 {{ $expTrend <= 0 ? 'text-green-500' : 'text-red-500' }}">
                                    {{ $expTrend >= 0 ? '▲' : '▼' }} {{ number_format(abs($expTrend), 1) }}% vs mês anterior
                                </p>
                            @endif
                        </div>
                        <div class="p-3 rounded-full bg-red-100 dark:bg-red-900/50">
                            <svg class="w-6 h-6 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m0 0l6.75-6.75M12 19.5l-6.75-6.75"/></svg>
                        </div>
                    </div>
                </div>

                {{-- Balanço do Mês --}}
                <div class="kpi-card animate-card bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Balanço do Mês</p>
                            <p class="text-2xl font-bold mt-1 {{ $monthlyBalance >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                                R$ {{ number_format($monthlyBalance, 2, ',', '.') }}
                            </p>
                        </div>
                        <div class="p-3 rounded-full {{ $monthlyBalance >= 0 ? 'bg-green-100 dark:bg-green-900/50' : 'bg-red-100 dark:bg-red-900/50' }}">
                            <svg class="w-6 h-6 {{ $monthlyBalance >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/></svg>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ── Charts Row ─────────────────────────────────────── --}}
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Receitas vs Despesas</h3>
                    <div style="height: 280px;"><canvas id="incomeExpenseChart"></canvas></div>
                </div>
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Despesas do Mês</h3>
                    @if($expensesByCategory->isNotEmpty())
                        <div style="height: 280px;"><canvas id="categoryChart"></canvas></div>
                    @else
                        <p class="text-sm text-gray-500 dark:text-gray-400 text-center py-12">Sem despesas este mês</p>
                    @endif
                </div>
            </div>

            {{-- ── Daily Cash Flow ────────────────────────────────── --}}
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Evolução do Saldo (Mês Atual)</h3>
                <div style="height: 300px;"><canvas id="cashFlowChart"></canvas></div>
            </div>

            {{-- ── Contas + Categorias ────────────────────────────── --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Minhas Contas</h3>
                            <a href="{{ route('accounts.index') }}" class="text-sm text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300">Ver todas →</a>
                        </div>
                        @if($accounts->isEmpty())
                            <p class="text-sm text-gray-500 dark:text-gray-400 text-center py-4">Nenhuma conta cadastrada.</p>
                        @else
                            <div class="space-y-3">
                                @foreach($accounts as $account)
                                    <div class="flex items-center justify-between p-3 rounded-lg bg-gray-50 dark:bg-gray-700/50 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-default">
                                        <div class="flex items-center">
                                            @if($account->color)
                                                <span class="w-3 h-3 rounded-full mr-3 flex-shrink-0" style="background-color: {{ $account->color }}"></span>
                                            @endif
                                            <div>
                                                <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $account->name }}</p>
                                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $account->type->label() }}</p>
                                            </div>
                                        </div>
                                        <span class="text-sm font-mono font-semibold {{ $account->current_balance >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                                            R$ {{ number_format($account->current_balance, 2, ',', '.') }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Despesas por Categoria</h3>
                        @if($expensesByCategory->isEmpty())
                            <p class="text-sm text-gray-500 dark:text-gray-400 text-center py-4">Nenhuma despesa neste mês.</p>
                        @else
                            <div class="space-y-3">
                                @foreach($expensesByCategory as $cat)
                                    @php $pct = $monthlyExpense > 0 ? ($cat['total'] / $monthlyExpense) * 100 : 0; @endphp
                                    <div class="group">
                                        <div class="flex items-center justify-between mb-1">
                                            <div class="flex items-center">
                                                <span class="w-2.5 h-2.5 rounded-full mr-2 flex-shrink-0" style="background-color: {{ $cat['color'] }}"></span>
                                                <span class="text-sm text-gray-700 dark:text-gray-300">{{ $cat['name'] }}</span>
                                            </div>
                                            <span class="text-sm font-mono text-gray-900 dark:text-gray-100">R$ {{ number_format($cat['total'], 2, ',', '.') }}</span>
                                        </div>
                                        <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                                            <div class="h-2 rounded-full transition-all duration-700" style="width: {{ $pct }}%; background-color: {{ $cat['color'] }}"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- ── Faturas + Orçamentos ───────────────────────────── --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Faturas Abertas</h3>
                            <span class="text-sm font-mono font-semibold text-red-600 dark:text-red-400">R$ {{ number_format($totalOpenInvoices, 2, ',', '.') }}</span>
                        </div>
                        @if($openInvoices->isEmpty())
                            <p class="text-sm text-gray-500 dark:text-gray-400 text-center py-4">Nenhuma fatura pendente. 🎉</p>
                        @else
                            <div class="space-y-3">
                                @foreach($openInvoices as $invoice)
                                    @php $daysUntilDue = now()->diffInDays($invoice->due_date, false); @endphp
                                    <div class="flex items-center justify-between p-3 rounded-lg bg-gray-50 dark:bg-gray-700/50 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                                        <div class="flex items-center">
                                            <span class="w-3 h-3 rounded-full mr-3 flex-shrink-0" style="background-color: {{ $invoice->card_color ?? '#6366f1' }}"></span>
                                            <div>
                                                <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $invoice->card_name }}</p>
                                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                                    Vence {{ $invoice->due_date->format('d/m') }}
                                                    @if($daysUntilDue <= 3 && $daysUntilDue >= 0)
                                                        <span class="inline-flex items-center rounded-full px-1.5 py-0.5 text-xs font-bold bg-red-100 dark:bg-red-900/50 text-red-700 dark:text-red-300 ml-1">{{ $daysUntilDue == 0 ? 'HOJE' : 'em '.$daysUntilDue.'d' }}</span>
                                                    @else
                                                        <span class="inline-flex items-center rounded-full px-1.5 py-0.5 text-xs font-medium ml-1" style="background-color: {{ $invoice->status->color() }}20; color: {{ $invoice->status->color() }}">{{ $invoice->status->label() }}</span>
                                                    @endif
                                                </p>
                                            </div>
                                        </div>
                                        <span class="text-sm font-mono font-semibold text-gray-900 dark:text-gray-100">R$ {{ number_format($invoice->total_amount, 2, ',', '.') }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Orçamentos do Mês</h3>
                        @if($budgets->isEmpty())
                            <p class="text-sm text-gray-500 dark:text-gray-400 text-center py-4">Nenhum orçamento definido para este mês.</p>
                        @else
                            <div class="space-y-4">
                                @foreach($budgets as $budget)
                                    @php $barColor = $budget->percentage >= 100 ? '#ef4444' : ($budget->percentage >= 80 ? '#f59e0b' : '#22c55e'); @endphp
                                    <div>
                                        <div class="flex items-center justify-between mb-1">
                                            <span class="text-sm text-gray-700 dark:text-gray-300">{{ $budget->category?->name ?? $budget->name }}</span>
                                            <span class="text-xs text-gray-500 dark:text-gray-400">R$ {{ number_format($budget->spent, 2, ',', '.') }} / R$ {{ number_format($budget->amount, 2, ',', '.') }}</span>
                                        </div>
                                        <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2.5">
                                            <div class="h-2.5 rounded-full transition-all duration-700" style="width: {{ min($budget->percentage, 100) }}%; background-color: {{ $barColor }}"></div>
                                        </div>
                                        <p class="text-xs text-right mt-0.5" style="color: {{ $barColor }}">{{ number_format($budget->percentage, 0) }}%</p>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- ── Últimas Transações ─────────────────────────────── --}}
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Últimas Transações</h3>
                        <a href="{{ route('transactions.index') }}" class="text-sm text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300">Ver todas →</a>
                    </div>
                    @if($recentTransactions->isEmpty())
                        <p class="text-sm text-gray-500 dark:text-gray-400 text-center py-4">Nenhuma transação registrada.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                <thead>
                                    <tr>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Data</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Descrição</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Categoria</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Valor</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                    @foreach($recentTransactions as $tx)
                                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                                            <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ $tx->date->format('d/m') }}</td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <span class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $tx->description }}</span>
                                                @if($tx->isInstallment())
                                                    <span class="text-xs text-gray-400 ml-1">{{ $tx->installmentLabel() }}</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                                @if($tx->category)
                                                    <div class="flex items-center"><span class="w-2 h-2 rounded-full mr-1.5" style="background-color: {{ $tx->category->color ?? '#6b7280' }}"></span>{{ $tx->category->name }}</div>
                                                @else — @endif
                                            </td>
                                            <td class="px-4 py-3 text-sm text-right font-mono whitespace-nowrap {{ $tx->isIncome() ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                                                {{ $tx->isIncome() ? '+' : '-' }} R$ {{ number_format($tx->amount, 2, ',', '.') }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            {{-- ══════════════════════════════════════════════════════ --}}
            {{-- ── INVESTIMENTOS (resumo) ────────────────────────── --}}
            @if($invTotalCurrent > 0 || $invTotalInvested > 0)
            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                        <svg class="w-5 h-5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2 20h.01M7 20v-4M12 20V10M17 20V4"/></svg>
                        Investimentos
                    </h3>
                    <a href="{{ route('investments.index') }}" class="text-sm text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300">Ver detalhes →</a>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Investido</p>
                        <p class="text-lg font-bold text-gray-900 dark:text-white">R$ {{ number_format($invTotalInvested, 2, ',', '.') }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Valor Atual</p>
                        <p class="text-lg font-bold text-indigo-600 dark:text-indigo-400">R$ {{ number_format($invTotalCurrent, 2, ',', '.') }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Lucro</p>
                        <p class="text-lg font-bold {{ $invTotalProfit >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                            {{ $invTotalProfit >= 0 ? '+' : '' }}R$ {{ number_format($invTotalProfit, 2, ',', '.') }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Rentabilidade</p>
                        <p class="text-lg font-bold {{ $invProfitPct >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                            {{ $invProfitPct >= 0 ? '+' : '' }}{{ number_format($invProfitPct, 2, ',', '.') }}%
                        </p>
                    </div>
                </div>
            </div>
            @endif

        </div>
    </div>

    {{-- ── Chart.js Scripts ─────────────────────────────────── --}}
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const isDark = document.documentElement.classList.contains('dark');
        const textColor = isDark ? '#d1d5db' : '#4b5563';
        const gridColor = isDark ? '#374151' : '#e5e7eb';
        const fmt = (v) => 'R$ ' + v.toLocaleString('pt-BR', { minimumFractionDigits: 2 });

        // ── Income vs Expenses Bar Chart ──
        const barCtx = document.getElementById('incomeExpenseChart');
        if (barCtx) {
            new Chart(barCtx, {
                type: 'bar',
                data: {
                    labels: @json($chartLabels),
                    datasets: [
                        { label: 'Receitas', data: @json($chartIncome), backgroundColor: isDark ? '#22c55e90' : '#22c55e', borderRadius: 6, borderSkipped: false },
                        { label: 'Despesas', data: @json($chartExpense), backgroundColor: isDark ? '#ef444490' : '#ef4444', borderRadius: 6, borderSkipped: false }
                    ]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { labels: { color: textColor, usePointStyle: true, padding: 20 } }, tooltip: { callbacks: { label: (ctx) => ctx.dataset.label + ': ' + fmt(ctx.parsed.y) } } },
                    scales: { x: { ticks: { color: textColor }, grid: { display: false } }, y: { ticks: { color: textColor, callback: (v) => 'R$ ' + v.toLocaleString('pt-BR') }, grid: { color: gridColor } } }
                }
            });
        }

        // ── Category Doughnut ──
        const catCtx = document.getElementById('categoryChart');
        if (catCtx) {
            const catData = @json($expensesByCategory);
            new Chart(catCtx, {
                type: 'doughnut',
                data: { labels: catData.map(c => c.name), datasets: [{ data: catData.map(c => c.total), backgroundColor: catData.map(c => c.color), borderWidth: isDark ? 0 : 2, borderColor: isDark ? '#1f2937' : '#fff', hoverOffset: 6 }] },
                options: {
                    responsive: true, maintainAspectRatio: false, cutout: '60%',
                    plugins: { legend: { position: 'bottom', labels: { color: textColor, usePointStyle: true, padding: 12, font: { size: 11 } } }, tooltip: { callbacks: { label: (ctx) => ctx.label + ': ' + fmt(ctx.parsed) } } }
                }
            });
        }

        // ── Cash Flow Line ──
        const cfCtx = document.getElementById('cashFlowChart');
        if (cfCtx) {
            const cfData = @json($cashFlowData);
            const todayIdx = {{ $todayIndex !== false ? $todayIndex : 'null' }};
            const pointBg = cfData.map((_, i) => i === todayIdx ? '#ef4444' : (isDark ? '#818cf8' : '#6366f1'));
            const pointR = cfData.map((_, i) => i === todayIdx ? 6 : 2);
            new Chart(cfCtx, {
                type: 'line',
                data: { labels: @json($cashFlowLabelsFormatted), datasets: [{ label: 'Saldo', data: cfData, borderColor: isDark ? '#818cf8' : '#6366f1', backgroundColor: isDark ? 'rgba(129,140,248,.1)' : 'rgba(99,102,241,.1)', borderWidth: 2, fill: true, tension: .3, pointBackgroundColor: pointBg, pointRadius: pointR }] },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { display: false }, tooltip: { callbacks: { label: (ctx) => fmt(ctx.parsed.y) } },
                        annotation: todayIdx !== null ? { annotations: { todayLine: { type: 'line', xMin: todayIdx, xMax: todayIdx, borderColor: '#ef4444', borderWidth: 1, borderDash: [4,4] } } } : {}
                    },
                    scales: { x: { ticks: { color: textColor }, grid: { display: false } }, y: { ticks: { color: textColor, callback: (v) => 'R$ ' + v.toLocaleString('pt-BR') }, grid: { color: gridColor } } }
                }
            });
        }

    });
    </script>
</x-app-layout>
