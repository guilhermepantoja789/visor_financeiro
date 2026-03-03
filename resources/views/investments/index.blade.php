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

            {{-- KPI Cards --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 transition-colors">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Investido</p>
                    <p class="text-2xl font-bold mt-1 text-gray-900 dark:text-white">
                        R$ {{ number_format($totalInvested, 2, ',', '.') }}
                    </p>
                </div>
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 transition-colors">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Valor Atual</p>
                    <p class="text-2xl font-bold mt-1 text-indigo-600 dark:text-indigo-400">
                        R$ {{ number_format($totalCurrent, 2, ',', '.') }}
                    </p>
                </div>
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 transition-colors">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Lucro / Prejuízo</p>
                    <p class="text-2xl font-bold mt-1 {{ $totalProfit >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                        R$ {{ number_format($totalProfit, 2, ',', '.') }}
                    </p>
                </div>
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 transition-colors">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Rentabilidade</p>
                    <p class="text-2xl font-bold mt-1 {{ $profitPercentage >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                        {{ number_format($profitPercentage, 2, ',', '.') }}%
                    </p>
                </div>
            </div>

            {{-- Category Summary --}}
            @if($byCategory->isNotEmpty())
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 transition-colors">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Por Categoria</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach($byCategory as $catName => $catData)
                            @php
                                $catProfit = $catData['total_current'] - $catData['total_invested'];
                                $catPct = $catData['total_invested'] > 0 ? ($catProfit / $catData['total_invested']) * 100 : 0;
                            @endphp
                            <div class="p-4 rounded-lg bg-gray-50 dark:bg-gray-700/50">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ $catName }}</span>
                                    <span class="text-xs text-gray-500 dark:text-gray-400">{{ $catData['count'] }} ativo(s)</span>
                                </div>
                                <p class="text-lg font-bold text-gray-900 dark:text-white">R$ {{ number_format($catData['total_current'], 2, ',', '.') }}</p>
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
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Atual</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Rent.</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($investments as $inv)
                                @php $pct = $inv->profitPercentage(); @endphp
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
                                        R$ {{ number_format($inv->current_amount, 2, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono {{ $pct >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                                        {{ $pct >= 0 ? '+' : '' }}{{ number_format($pct, 2, ',', '.') }}%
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
        </div>
    </div>
</x-app-layout>
