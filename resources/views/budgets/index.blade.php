<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Orçamentos</h2>
            <a href="{{ route('budgets.create', ['year' => $year, 'month' => $month]) }}"
               class="inline-flex justify-center items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150 w-full sm:w-auto">
                + Novo Orçamento
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="rounded-md bg-green-50 dark:bg-green-900/30 p-4">
                    <p class="text-sm font-medium text-green-800 dark:text-green-300">{{ session('success') }}</p>
                </div>
            @endif

            {{-- Month Navigation --}}
            @php
                $prev = \Carbon\Carbon::create($year, $month, 1)->subMonth();
                $next = \Carbon\Carbon::create($year, $month, 1)->addMonth();
            @endphp
            <div class="flex items-center justify-between">
                <a href="{{ route('budgets.index', ['year' => $prev->year, 'month' => $prev->month]) }}"
                   class="text-sm text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300">← {{ $months[$prev->month] }}</a>
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">{{ $months[$month] }} / {{ $year }}</h3>
                <a href="{{ route('budgets.index', ['year' => $next->year, 'month' => $next->month]) }}"
                   class="text-sm text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300">{{ $months[$next->month] }} →</a>
            </div>

            {{-- KPI Summary --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 transition-colors">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Orçamento Total</p>
                    <p class="text-2xl font-bold mt-1 text-gray-900 dark:text-white">R$ {{ number_format($totalBudget, 2, ',', '.') }}</p>
                </div>
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 transition-colors">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Gasto</p>
                    <p class="text-2xl font-bold mt-1 {{ $totalSpent <= $totalBudget ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                        R$ {{ number_format($totalSpent, 2, ',', '.') }}
                    </p>
                </div>
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 transition-colors">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Utilização</p>
                    @php
                        $barColor = $totalPercentage >= 100 ? '#ef4444' : ($totalPercentage >= 80 ? '#f59e0b' : '#22c55e');
                    @endphp
                    <p class="text-2xl font-bold mt-1" style="color: {{ $barColor }}">{{ number_format($totalPercentage, 0) }}%</p>
                    <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2 mt-2">
                        <div class="h-2 rounded-full transition-all duration-500" style="width: {{ min($totalPercentage, 100) }}%; background-color: {{ $barColor }}"></div>
                    </div>
                </div>
            </div>

            {{-- Copy from previous month --}}
            @if($budgets->isEmpty())
                @php $prevMonthForCopy = \Carbon\Carbon::create($year, $month, 1)->subMonth(); @endphp
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg transition-colors">
                    <div class="p-12 text-center">
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                        </svg>
                        <h3 class="mt-2 text-sm font-semibold text-gray-900 dark:text-white">Nenhum orçamento para {{ $months[$month] }}</h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Crie manualmente ou copie do mês anterior.</p>
                        <div class="mt-6 flex flex-col sm:flex-row justify-center gap-3">
                            <a href="{{ route('budgets.create', ['year' => $year, 'month' => $month]) }}"
                               class="inline-flex justify-center items-center rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 w-full sm:w-auto">
                                + Criar Novo
                            </a>
                            <form method="POST" action="{{ route('budgets.copy') }}" class="w-full sm:w-auto">
                                @csrf
                                <input type="hidden" name="from_year" value="{{ $prevMonthForCopy->year }}">
                                <input type="hidden" name="from_month" value="{{ $prevMonthForCopy->month }}">
                                <input type="hidden" name="to_year" value="{{ $year }}">
                                <input type="hidden" name="to_month" value="{{ $month }}">
                                <button type="submit" class="inline-flex justify-center items-center rounded-md bg-gray-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-gray-500 w-full">
                                    📋 Copiar de {{ $months[$prevMonthForCopy->month] }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @else
                {{-- Budget Cards --}}
                <div class="space-y-4">
                    @foreach($budgets as $budget)
                        @php
                            $color = $budget->percentage >= 100 ? '#ef4444' : ($budget->percentage >= 80 ? '#f59e0b' : '#22c55e');
                        @endphp
                        <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 transition-colors">
                            <div class="flex flex-col sm:flex-row justify-between mb-3 gap-2">
                                <div class="flex items-center gap-3 mb-2 sm:mb-0">
                                    @if($budget->category?->color)
                                        <span class="w-3 h-3 rounded-full flex-shrink-0" style="background-color: {{ $budget->category->color }}"></span>
                                    @endif
                                    <div>
                                        <h4 class="font-semibold text-gray-900 dark:text-white">{{ $budget->name }}</h4>
                                        @if($budget->category)
                                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $budget->category->name }}</p>
                                        @endif
                                    </div>
                                </div>
                                <div class="flex items-center justify-between sm:justify-end gap-3 text-sm">
                                    <span class="font-mono text-gray-500 dark:text-gray-400">
                                        R$ {{ number_format($budget->spent, 2, ',', '.') }}
                                        <span class="text-gray-400 dark:text-gray-500">/</span>
                                        R$ {{ number_format($budget->amount, 2, ',', '.') }}
                                    </span>
                                    <div>
                                        <a href="{{ route('budgets.edit', $budget) }}" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 mx-2">Editar</a>
                                        <form method="POST" action="{{ route('budgets.destroy', $budget) }}" class="inline" onsubmit="return confirm('Excluir este orçamento?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 dark:text-red-400 hover:text-red-900">Excluir</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-3">
                                <div class="h-3 rounded-full transition-all duration-500" style="width: {{ min($budget->percentage, 100) }}%; background-color: {{ $color }}"></div>
                            </div>
                            <div class="flex justify-between mt-1.5 text-xs">
                                <span style="color: {{ $color }}">{{ number_format($budget->percentage, 0) }}% utilizado</span>
                                <span class="text-gray-500 dark:text-gray-400">
                                    Restam R$ {{ number_format(max($budget->remaining, 0), 2, ',', '.') }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Copy to next month --}}
                <div class="flex justify-end">
                    <form method="POST" action="{{ route('budgets.copy') }}" class="inline">
                        @csrf
                        <input type="hidden" name="from_year" value="{{ $year }}">
                        <input type="hidden" name="from_month" value="{{ $month }}">
                        <input type="hidden" name="to_year" value="{{ $next->year }}">
                        <input type="hidden" name="to_month" value="{{ $next->month }}">
                        <button type="submit" class="text-sm text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300">
                            📋 Copiar para {{ $months[$next->month] }}
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
