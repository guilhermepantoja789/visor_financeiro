<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">{{ $investment->name }}</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    {{ $investment->type->label() }} · {{ $investment->institution }}
                    @if($investment->ticker) · {{ $investment->ticker }} @endif
                </p>
            </div>
            <a href="{{ route('investments.index') }}" class="text-sm text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 w-full sm:w-auto text-left sm:text-right">← Voltar</a>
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
            @php
                $net = $investment->netAmount();
                $netProfit = $net - $investment->invested_amount;
                $netPct = $investment->invested_amount > 0 ? ($netProfit / $investment->invested_amount) * 100 : 0;
            @endphp
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 transition-colors">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Investido</p>
                    <p class="text-xl font-bold mt-1 text-gray-900 dark:text-white">
                        R$ {{ number_format($investment->invested_amount, 2, ',', '.') }}
                    </p>
                </div>
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 transition-colors">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Valor Líquido</p>
                    <p class="text-xl font-bold mt-1 text-indigo-600 dark:text-indigo-400">
                        R$ {{ number_format($net, 2, ',', '.') }}
                    </p>
                    @if($net != $investment->current_amount)
                        <p class="text-xs text-gray-400 mt-1">Bruto: R$ {{ number_format($investment->current_amount, 2, ',', '.') }}</p>
                    @endif
                </div>
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 transition-colors">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Lucro Líquido</p>
                    <p class="text-xl font-bold mt-1 {{ $netProfit >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                        {{ $netProfit >= 0 ? '+' : '' }}R$ {{ number_format($netProfit, 2, ',', '.') }}
                    </p>
                </div>
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 transition-colors">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Rentabilidade Líq.</p>
                    <p class="text-xl font-bold mt-1 {{ $netPct >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                        {{ $netPct >= 0 ? '+' : '' }}{{ number_format($netPct, 2, ',', '.') }}%
                    </p>
                </div>
            </div>

            {{-- IOF / IR Info (for taxable types) --}}
            @if($investment->type->isTaxable() && $investment->profitAmount() > 0 && !$investment->isTesouroSelic())
                @php $taxes = $investment->taxDeductions(); @endphp
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 transition-colors">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-3">💰 Valor Líquido (após impostos)</h3>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm">
                        <div>
                            <p class="text-gray-500 dark:text-gray-400">IR ({{ number_format($investment->irRate(), 1) }}%)</p>
                            <p class="font-semibold text-red-600 dark:text-red-400">- R$ {{ number_format($taxes['ir'], 2, ',', '.') }}</p>
                        </div>
                        <div>
                            <p class="text-gray-500 dark:text-gray-400">IOF ({{ number_format($investment->iofRate(), 0) }}%)</p>
                            <p class="font-semibold {{ $taxes['iof'] > 0 ? 'text-red-600 dark:text-red-400' : 'text-green-600 dark:text-green-400' }}">
                                {{ $taxes['iof'] > 0 ? '- R$ ' . number_format($taxes['iof'], 2, ',', '.') : 'Isento' }}
                            </p>
                        </div>
                        <div>
                            <p class="text-gray-500 dark:text-gray-400">Total Deduções</p>
                            <p class="font-semibold text-red-600 dark:text-red-400">- R$ {{ number_format($taxes['total'], 2, ',', '.') }}</p>
                        </div>
                        <div>
                            <p class="text-gray-500 dark:text-gray-400">Valor Líquido</p>
                            <p class="font-bold text-green-600 dark:text-green-400 text-lg">R$ {{ number_format($investment->netAmount(), 2, ',', '.') }}</p>
                        </div>
                    </div>
                    <p class="text-xs text-gray-400 mt-2">{{ $investment->daysSinceStart() }} dias desde a aplicação. Alíquota de IR: {{ number_format($investment->irRate(), 1) }}%.</p>
                </div>
            @endif

            {{-- Info --}}
            @if($investment->annual_yield_rate || $investment->maturity_date || $investment->notes)
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 transition-colors">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                        @if($investment->annual_yield_rate)
                            <div>
                                <p class="text-gray-500 dark:text-gray-400">Taxa Anual</p>
                                <p class="font-semibold text-gray-900 dark:text-white">{{ number_format($investment->annual_yield_rate, 2, ',', '.') }}%</p>
                            </div>
                        @endif
                        @if($investment->maturity_date)
                            <div>
                                <p class="text-gray-500 dark:text-gray-400">Vencimento</p>
                                <p class="font-semibold text-gray-900 dark:text-white">{{ $investment->maturity_date->format('d/m/Y') }}</p>
                            </div>
                        @endif
                        @if($investment->notes)
                            <div class="sm:col-span-3">
                                <p class="text-gray-500 dark:text-gray-400">Observações</p>
                                <p class="text-gray-700 dark:text-gray-300">{{ $investment->notes }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Tesouro Selic: Snapshot Import --}}
            @if($investment->isTesouroSelic())
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 transition-colors">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">📊 Importar Planilha Mensal</h3>

                    @if(session('error'))
                        <div class="rounded-md bg-red-50 dark:bg-red-900/30 p-3 mb-4">
                            <p class="text-sm font-medium text-red-800 dark:text-red-300">{{ session('error') }}</p>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('investments.import-snapshot', $investment) }}" enctype="multipart/form-data">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
                            <div>
                                <x-input-label for="snapshot_month" value="Mês" class="dark:text-gray-300" />
                                <select id="snapshot_month" name="snapshot_month"
                                        class="mt-1 block w-full text-sm border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    @foreach(['Jan','Fev','Mar','Abr','Mai','Jun','Jul','Ago','Set','Out','Nov','Dez'] as $idx => $mon)
                                        <option value="{{ $idx + 1 }}" {{ now()->month == $idx + 1 ? 'selected' : '' }}>{{ $mon }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <x-input-label for="snapshot_year" value="Ano" class="dark:text-gray-300" />
                                <x-text-input id="snapshot_year" name="snapshot_year" type="number" min="2020" max="2099"
                                              class="mt-1 block w-full text-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                              :value="now()->year" required />
                            </div>
                            <div>
                                <x-input-label for="spreadsheet" value="Planilha (.xlsx)" class="dark:text-gray-300" />
                                <input type="file" id="spreadsheet" name="spreadsheet" accept=".xlsx"
                                       class="mt-1 block w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 dark:file:bg-indigo-900/50 file:text-indigo-700 dark:file:text-indigo-300 hover:file:bg-indigo-100" required />
                            </div>
                            <div>
                                <x-primary-button class="w-full justify-center">Importar</x-primary-button>
                            </div>
                        </div>
                        <x-input-error :messages="$errors->get('spreadsheet')" class="mt-2" />
                    </form>
                </div>

                {{-- Snapshot History --}}
                @if($snapshots->isNotEmpty())
                    <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg transition-colors">
                        <div class="p-6">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Histórico de Snapshots</h3>
                            <div class="overflow-x-auto -mx-6 sm:mx-0">
                                <div class="inline-block min-w-full align-middle">
                                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                        <thead>
                                            <tr>
                                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Período</th>
                                                <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Investido</th>
                                                <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Bruto</th>
                                                <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Líquido</th>
                                                <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Lucro</th>
                                                <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Rent.</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                            @foreach($snapshots as $snap)
                                                @php $sProfit = $snap->profit(); $sPct = $snap->profitPercentage(); @endphp
                                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                                    <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-gray-100">{{ $snap->periodLabel() }}</td>
                                                    <td class="px-4 py-3 text-sm text-right font-mono text-gray-700 dark:text-gray-300">R$ {{ number_format($snap->invested_amount, 2, ',', '.') }}</td>
                                                    <td class="px-4 py-3 text-sm text-right font-mono text-gray-700 dark:text-gray-300">R$ {{ number_format($snap->gross_amount, 2, ',', '.') }}</td>
                                                    <td class="px-4 py-3 text-sm text-right font-mono font-semibold text-gray-900 dark:text-white">R$ {{ number_format($snap->net_amount, 2, ',', '.') }}</td>
                                                    <td class="px-4 py-3 text-sm text-right font-mono {{ $sProfit >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                                                        {{ $sProfit >= 0 ? '+' : '' }}R$ {{ number_format($sProfit, 2, ',', '.') }}
                                                    </td>
                                                    <td class="px-4 py-3 text-sm text-right font-mono {{ $sPct >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                                                        {{ $sPct >= 0 ? '+' : '' }}{{ number_format($sPct, 2, ',', '.') }}%
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            @endif

            {{-- Nova Movimentação --}}
            @if(!$investment->isTesouroSelic())
            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 transition-colors">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Nova Movimentação</h3>

                <form method="POST" action="{{ route('investments.movements.store', $investment) }}">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-6 gap-4 items-end">
                        <div>
                            <x-input-label for="mov_type" value="Tipo" class="dark:text-gray-300" />
                            <select id="mov_type" name="type"
                                    class="mt-1 block w-full text-sm border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                @foreach($movementTypes as $mType)
                                    <option value="{{ $mType->value }}">{{ $mType->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <x-input-label for="account_id" value="Conta" class="dark:text-gray-300" />
                            <select id="account_id" name="account_id"
                                    class="mt-1 block w-full text-sm border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" required>
                                <option value="">Selecione...</option>
                                @foreach($accounts as $account)
                                    <option value="{{ $account->id }}">{{ $account->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <x-input-label for="mov_amount" value="Valor (R$)" class="dark:text-gray-300" />
                            <x-text-input id="mov_amount" name="amount" type="number" step="0.01" min="0.01" class="mt-1 block w-full text-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white" required />
                        </div>
                        <div>
                            <x-input-label for="mov_date" value="Data" class="dark:text-gray-300" />
                            <x-text-input id="mov_date" name="date" type="date" class="mt-1 block w-full text-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                          :value="now()->format('Y-m-d')" required />
                        </div>
                        <div>
                            <x-input-label for="mov_notes" value="Nota (opc.)" class="dark:text-gray-300" />
                            <x-text-input id="mov_notes" name="notes" type="text" class="mt-1 block w-full text-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white" />
                        </div>
                        <div>
                            <x-primary-button class="w-full justify-center">Registrar</x-primary-button>
                        </div>
                    </div>
                    <x-input-error :messages="$errors->get('amount')" class="mt-2" />
                    <x-input-error :messages="$errors->get('type')" class="mt-2" />
                    <x-input-error :messages="$errors->get('account_id')" class="mt-2" />
                </form>
            </div>
            @endif

            {{-- Histórico de Movimentações --}}
            @if($investment->movements->isNotEmpty())
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg transition-colors">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Histórico de Movimentações</h3>

                        <div class="overflow-x-auto -mx-6 sm:mx-0">
                            <div class="inline-block min-w-full align-middle">
                                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                    <thead>
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Data</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Tipo</th>
                                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Valor</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Nota</th>
                                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach($investment->movements as $mov)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                        <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">{{ $mov->date->format('d/m/Y') }}</td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium {{ $mov->isCredit() ? 'bg-green-100 dark:bg-green-900/50 text-green-800 dark:text-green-300' : 'bg-red-100 dark:bg-red-900/50 text-red-800 dark:text-red-300' }}">
                                                {{ $mov->type->label() }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-sm text-right font-mono {{ $mov->isCredit() ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                                            {{ $mov->isCredit() ? '+' : '-' }} R$ {{ number_format($mov->amount, 2, ',', '.') }}
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">{{ $mov->notes ?? '—' }}</td>
                                        <td class="px-4 py-3 text-right">
                                            <form method="POST" action="{{ route('investments.movements.destroy', [$investment, $mov]) }}"
                                                  class="inline" onsubmit="return confirm('Excluir esta movimentação?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs text-red-600 dark:text-red-400 hover:text-red-900">✕</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                            </div>
                        </div>
                </div>
            </div>
            @endif

        </div>
    </div>
</x-app-layout>
