<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Investimentos</h2>
            <div class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
                <form method="POST" action="{{ route('investments.update-yields') }}" class="w-full sm:w-auto">
                    @csrf
                    <button type="submit"
                            title="Atualiza os rendimentos de CDBs, LCI, etc. com a taxa mais recente do banco central."
                            class="inline-flex justify-center items-center px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-300 uppercase tracking-widest shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:opacity-25 transition ease-in-out duration-150 w-full sm:w-auto">
                        🔄 Atualizar
                    </button>
                </form>
                <a href="{{ route('investments.create') }}"
                   class="inline-flex justify-center items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150 w-full sm:w-auto">
                    + Novo
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="rounded-md bg-green-50 dark:bg-green-900/30 p-4">
                    <p class="text-sm font-medium text-green-800 dark:text-green-300">{{ session('success') }}</p>
                </div>
            @endif
            @if (session('error'))
                <div class="rounded-md bg-red-50 dark:bg-red-900/30 p-4">
                    <p class="text-sm font-medium text-red-800 dark:text-red-300">{{ session('error') }}</p>
                </div>
            @endif

            {{-- Bulk Snapshot Import --}}
            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-4">
                <form method="POST" action="{{ route('investments.import-bulk-snapshot') }}" enctype="multipart/form-data"
                      class="flex flex-col sm:flex-row items-center gap-3">
                    @csrf
                    <div class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
                        <span>📊</span>
                        <span class="font-medium">Importar Extrato Tesouro Selic:</span>
                    </div>
                    <input type="file" name="spreadsheet" accept=".xlsx" required
                           class="text-sm text-gray-500 dark:text-gray-400 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-sm file:font-medium file:bg-indigo-50 file:text-indigo-700 dark:file:bg-indigo-900/30 dark:file:text-indigo-300 hover:file:bg-indigo-100 cursor-pointer">
                    <button type="submit"
                            class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition">
                        Importar
                    </button>
                </form>
            </div>

            {{-- KPI Cards --}}
            @php
                $netProfit = $totalNet - $totalInvested;
                $netProfitPct = $totalInvested > 0 ? ($netProfit / $totalInvested) * 100 : 0;
            @endphp
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 transition-colors">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Investido</p>
                    <p class="text-2xl font-bold mt-1 text-gray-900 dark:text-white">
                        R$ {{ number_format($totalInvested, 2, ',', '.') }}
                    </p>
                </div>
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 transition-colors">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Valor Líquido</p>
                    <p class="text-2xl font-bold mt-1 text-indigo-600 dark:text-indigo-400">
                        R$ {{ number_format($totalNet, 2, ',', '.') }}
                    </p>
                    @if($totalNet != $totalCurrent)
                        <p class="text-xs text-gray-400 mt-1">Bruto: R$ {{ number_format($totalCurrent, 2, ',', '.') }}</p>
                    @endif
                </div>
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 transition-colors">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Lucro Líquido</p>
                    <p class="text-2xl font-bold mt-1 {{ $netProfit >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                        {{ $netProfit >= 0 ? '+' : '' }}R$ {{ number_format($netProfit, 2, ',', '.') }}
                    </p>
                </div>
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 transition-colors">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Rentabilidade Líq.</p>
                    <p class="text-2xl font-bold mt-1 {{ $netProfitPct >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                        {{ $netProfitPct >= 0 ? '+' : '' }}{{ number_format($netProfitPct, 2, ',', '.') }}%
                    </p>
                </div>
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 transition-colors border-l-4 border-cyan-500">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Crescimento do Mês</p>
                    <p class="text-2xl font-bold mt-1 {{ $monthlyGrowth >= 0 ? 'text-cyan-600 dark:text-cyan-400' : 'text-red-600 dark:text-red-400' }}">
                        {{ $monthlyGrowth >= 0 ? '+' : '' }}R$ {{ number_format($monthlyGrowth, 2, ',', '.') }}
                    </p>
                    @if($prevMonthGrowth != 0)
                        <p class="text-xs text-gray-400 mt-1">Mês anterior: {{ $prevMonthGrowth >= 0 ? '+' : '' }}R$ {{ number_format($prevMonthGrowth, 2, ',', '.') }}</p>
                    @endif
                </div>
            </div>

            {{-- Category Summary --}}
            @if($byCategory->isNotEmpty())
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 transition-colors">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Por Categoria</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach($byCategory as $catName => $catData)
                            @php
                                $catProfit = $catData['total_net'] - $catData['total_invested'];
                                $catPct = $catData['total_invested'] > 0 ? ($catProfit / $catData['total_invested']) * 100 : 0;
                            @endphp
                            <div class="p-4 rounded-lg bg-gray-50 dark:bg-gray-700/50">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ $catName }}</span>
                                    <span class="text-xs text-gray-500 dark:text-gray-400">{{ $catData['count'] }} ativo(s)</span>
                                </div>
                                <p class="text-lg font-bold text-gray-900 dark:text-white">R$ {{ number_format($catData['total_net'], 2, ',', '.') }}</p>
                                <p class="text-xs {{ $catProfit >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                                    {{ $catProfit >= 0 ? '+' : '' }}R$ {{ number_format($catProfit, 2, ',', '.') }} ({{ number_format($catPct, 1, ',', '.') }}%)
                                </p>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Filters --}}
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('investments.index') }}"
                   class="px-3 py-1 rounded-full text-sm {{ !request()->hasAny(['category', 'status']) ? 'bg-indigo-600 text-white' : 'bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-300 dark:hover:bg-gray-600' }}">
                    Todos
                </a>
                @foreach($categories as $cat)
                    <a href="{{ route('investments.index', ['category' => $cat]) }}"
                       class="px-3 py-1 rounded-full text-sm {{ request('category') === $cat ? 'bg-indigo-600 text-white' : 'bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-300 dark:hover:bg-gray-600' }}">
                        {{ $cat }}
                    </a>
                @endforeach
            </div>

            {{-- Investments Table --}}
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg transition-colors">
                @if($investments->isEmpty())
                    <div class="p-12 text-center">
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2 20h.01M7 20v-4M12 20V10M17 20V4" />
                        </svg>
                        <h3 class="mt-2 text-sm font-semibold text-gray-900 dark:text-white">Nenhum investimento</h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Comece registrando seu primeiro investimento.</p>
                        <div class="mt-6">
                            <a href="{{ route('investments.create') }}"
                               class="inline-flex justify-center items-center rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 w-full sm:w-auto">
                                + Novo Investimento
                            </a>
                        </div>
                    </div>
                @else
                    <div class="overflow-x-auto -mx-4 sm:mx-0">
                        <div class="inline-block min-w-full align-middle">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700/50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Investimento</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Tipo</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Investido</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Líquido</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Rent. Líq.</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($investments as $inv)
                                @php
                                    $net = $inv->netAmount();
                                    $netProfit = $net - $inv->invested_amount;
                                    $netPct = $inv->invested_amount > 0 ? ($netProfit / $inv->invested_amount) * 100 : 0;
                                @endphp
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $inv->name }}</div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400">
                                            {{ $inv->institution }}
                                            @if($inv->ticker) · {{ $inv->ticker }} @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center rounded-full bg-indigo-100 dark:bg-indigo-900/50 px-2.5 py-0.5 text-xs font-medium text-indigo-800 dark:text-indigo-300">
                                            {{ $inv->type->label() }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono text-gray-700 dark:text-gray-300">
                                        R$ {{ number_format($inv->invested_amount, 2, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono font-semibold text-gray-900 dark:text-white">
                                        R$ {{ number_format($net, 2, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono {{ $netPct >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                                        {{ $netPct >= 0 ? '+' : '' }}{{ number_format($netPct, 2, ',', '.') }}%
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm space-x-2">
                                        <a href="{{ route('investments.show', $inv) }}" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300">Ver</a>
                                        <a href="{{ route('investments.edit', $inv) }}" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300">Editar</a>
                                        <form method="POST" action="{{ route('investments.destroy', $inv) }}" class="inline" onsubmit="return confirm('Excluir este investimento?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300">Excluir</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                        </div>
                    </div>
                @endif
            </div>

            {{-- ── Charts ────────────────────────────────────────── --}}
            @if($investments->isNotEmpty())

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Evolução Patrimonial</h3>
                    <span class="text-xs text-gray-400 dark:text-gray-500">Últimos 12 meses</span>
                </div>
                <div style="height: 300px;"><canvas id="portfolioChart"></canvas></div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Composição da Carteira</h3>
                    @if(!empty($invChartLabels))
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                            <div style="max-height: 220px;" class="flex justify-center"><canvas id="investmentChart"></canvas></div>
                            <div class="space-y-2">
                                @foreach($invChartLabels as $idx => $label)
                                    <div class="flex items-center justify-between p-2 rounded bg-gray-50 dark:bg-gray-700/50">
                                        <div class="flex items-center">
                                            <span class="w-3 h-3 rounded-full mr-2 flex-shrink-0" style="background-color: {{ $invChartColors[$idx % count($invChartColors)] }}"></span>
                                            <span class="text-sm text-gray-700 dark:text-gray-300">{{ $label }}</span>
                                        </div>
                                        <span class="text-sm font-mono text-gray-900 dark:text-white">R$ {{ number_format($invChartValues[$idx], 2, ',', '.') }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <p class="text-sm text-gray-500 text-center py-8">Nenhum investimento ativo</p>
                    @endif
                </div>
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Rendimentos Brutos Mensais</h3>
                    <div style="height: 260px;"><canvas id="yieldChart"></canvas></div>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-1">Projeções de Crescimento</h3>
                <p class="text-xs text-gray-400 dark:text-gray-500 mb-4">Baseado na taxa média ponderada de {{ number_format($avgAnnualRate, 2, ',', '.') }}% a.a.</p>
                <div class="grid grid-cols-3 gap-4 mb-4">
                    <div class="text-center p-3 rounded-lg bg-blue-50 dark:bg-blue-900/20">
                        <p class="text-xs text-blue-600 dark:text-blue-400 font-medium">Conservador (80%)</p>
                        <p class="text-sm font-bold text-blue-700 dark:text-blue-300 mt-1">R$ {{ number_format(end($projConservative), 2, ',', '.') }}</p>
                        <p class="text-xs text-blue-500 dark:text-blue-400">em 12 meses</p>
                    </div>
                    <div class="text-center p-3 rounded-lg bg-green-50 dark:bg-green-900/20">
                        <p class="text-xs text-green-600 dark:text-green-400 font-medium">Realista (100%)</p>
                        <p class="text-sm font-bold text-green-700 dark:text-green-300 mt-1">R$ {{ number_format(end($projRealistic), 2, ',', '.') }}</p>
                        <p class="text-xs text-green-500 dark:text-green-400">em 12 meses</p>
                    </div>
                    <div class="text-center p-3 rounded-lg bg-purple-50 dark:bg-purple-900/20">
                        <p class="text-xs text-purple-600 dark:text-purple-400 font-medium">Otimista (120%)</p>
                        <p class="text-sm font-bold text-purple-700 dark:text-purple-300 mt-1">R$ {{ number_format(end($projOptimistic), 2, ',', '.') }}</p>
                        <p class="text-xs text-purple-500 dark:text-purple-400">em 12 meses</p>
                    </div>
                </div>
                <div style="height: 300px;"><canvas id="projectionChart"></canvas></div>
            </div>

            @if($topPerformers->isNotEmpty())
            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Top Performers</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead><tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">#</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Investimento</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Tipo</th>
                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Investido</th>
                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Líquido</th>
                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Lucro Líq.</th>
                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Rent. Líq.</th>
                        </tr></thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($topPerformers as $idx => $inv)
                                @php $invNet = $inv->netAmount(); $invNetProfit = $invNet - $inv->invested_amount; $invNetPct = $inv->invested_amount > 0 ? ($invNetProfit / $inv->invested_amount) * 100 : 0; @endphp
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                    <td class="px-4 py-3"><span class="inline-flex items-center justify-center w-6 h-6 rounded-full text-xs font-bold {{ $idx === 0 ? 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/50 dark:text-yellow-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400' }}">{{ $idx + 1 }}</span></td>
                                    <td class="px-4 py-3"><p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $inv->name }}</p><p class="text-xs text-gray-500">{{ $inv->institution }}</p></td>
                                    <td class="px-4 py-3"><span class="inline-flex items-center rounded-full bg-indigo-100 dark:bg-indigo-900/50 px-2 py-0.5 text-xs font-medium text-indigo-800 dark:text-indigo-300">{{ $inv->type->label() }}</span></td>
                                    <td class="px-4 py-3 text-sm text-right font-mono text-gray-700 dark:text-gray-300">R$ {{ number_format($inv->invested_amount, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-sm text-right font-mono font-semibold text-gray-900 dark:text-white">R$ {{ number_format($invNet, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-sm text-right font-mono {{ $invNetProfit >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">{{ $invNetProfit >= 0 ? '+' : '' }}R$ {{ number_format($invNetProfit, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-sm text-right font-mono font-bold {{ $invNetPct >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">{{ $invNetPct >= 0 ? '+' : '' }}{{ number_format($invNetPct, 2, ',', '.') }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

            @endif
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const isDark = document.documentElement.classList.contains('dark');
        const textColor = isDark ? '#9ca3af' : '#6b7280';
        const gridColor = isDark ? 'rgba(255,255,255,.06)' : 'rgba(0,0,0,.06)';
        const fmt = (v) => 'R$ ' + v.toLocaleString('pt-BR', { minimumFractionDigits: 2 });

        const invCtx = document.getElementById('investmentChart');
        if (invCtx) { new Chart(invCtx, { type: 'doughnut', data: { labels: @json($invChartLabels), datasets: [{ data: @json($invChartValues), backgroundColor: @json($invChartColors), borderWidth: isDark ? 0 : 2, borderColor: isDark ? '#1f2937' : '#fff', hoverOffset: 6 }] }, options: { responsive: true, maintainAspectRatio: true, cutout: '55%', plugins: { legend: { display: false }, tooltip: { callbacks: { label: (ctx) => ctx.label + ': ' + fmt(ctx.parsed) } } } } }); }

        const pfCtx = document.getElementById('portfolioChart');
        if (pfCtx) { const g = pfCtx.getContext('2d'); const gr = g.createLinearGradient(0,0,0,300); gr.addColorStop(0, isDark ? 'rgba(99,102,241,.3)' : 'rgba(99,102,241,.2)'); gr.addColorStop(1, 'rgba(99,102,241,0)'); new Chart(pfCtx, { type: 'line', data: { labels: @json($portfolioLabels), datasets: [{ label: 'Patrimônio', data: @json($portfolioEvolution), borderColor: '#6366f1', backgroundColor: gr, borderWidth: 3, fill: true, tension: .4, pointBackgroundColor: '#6366f1', pointRadius: 4, pointHoverRadius: 6 }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { callbacks: { label: (ctx) => 'Patrimônio: ' + fmt(ctx.parsed.y) } } }, scales: { x: { ticks: { color: textColor }, grid: { display: false } }, y: { ticks: { color: textColor, callback: (v) => 'R$ ' + v.toLocaleString('pt-BR') }, grid: { color: gridColor } } } } }); }

        const yCtx = document.getElementById('yieldChart');
        if (yCtx) { const g = yCtx.getContext('2d'); const gr = g.createLinearGradient(0,0,0,260); gr.addColorStop(0, '#22c55e'); gr.addColorStop(1, isDark ? '#16a34a40' : '#22c55e80'); new Chart(yCtx, { type: 'bar', data: { labels: @json($grossYieldLabels), datasets: [{ label: 'Rendimentos Brutos', data: @json($grossYieldData), backgroundColor: gr, borderRadius: 6, borderSkipped: false }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { callbacks: { label: (ctx) => 'Rendimento Bruto: ' + fmt(ctx.parsed.y) } } }, scales: { x: { ticks: { color: textColor }, grid: { display: false } }, y: { ticks: { color: textColor, callback: (v) => 'R$ ' + v.toLocaleString('pt-BR') }, grid: { color: gridColor } } } } }); }

        const prCtx = document.getElementById('projectionChart');
        if (prCtx) { new Chart(prCtx, { type: 'line', data: { labels: @json($projectionLabels), datasets: [ { label: 'Conservador', data: @json($projConservative), borderColor: '#3b82f6', backgroundColor: 'rgba(59,130,246,.05)', borderWidth: 2, borderDash: [6,3], fill: false, tension: .3, pointRadius: 3, pointBackgroundColor: '#3b82f6' }, { label: 'Realista', data: @json($projRealistic), borderColor: '#22c55e', backgroundColor: 'rgba(34,197,94,.1)', borderWidth: 3, fill: true, tension: .3, pointRadius: 4, pointBackgroundColor: '#22c55e' }, { label: 'Otimista', data: @json($projOptimistic), borderColor: '#a855f7', backgroundColor: 'rgba(168,85,247,.05)', borderWidth: 2, borderDash: [6,3], fill: false, tension: .3, pointRadius: 3, pointBackgroundColor: '#a855f7' } ] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { labels: { color: textColor, usePointStyle: true, padding: 20 } }, tooltip: { callbacks: { label: (ctx) => ctx.dataset.label + ': ' + fmt(ctx.parsed.y) } } }, scales: { x: { ticks: { color: textColor }, grid: { display: false } }, y: { ticks: { color: textColor, callback: (v) => 'R$ ' + v.toLocaleString('pt-BR') }, grid: { color: gridColor } } } } }); }
    });
    </script>
</x-app-layout>

