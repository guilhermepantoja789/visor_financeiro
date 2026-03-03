<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <a href="{{ route('credit-cards.index') }}" class="text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
                </a>
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    Cartão: {{ $creditCard->name }}
                </h2>
            </div>
            <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-4">
                <span class="text-sm text-gray-500 dark:text-gray-400">Limite Disp: R$ {{ number_format($creditCard->availableLimit(), 2, ',', '.') }}</span>
                <span class="inline-flex items-center rounded-md bg-gray-50 dark:bg-gray-800 px-2 py-1 text-xs font-medium text-gray-600 dark:text-gray-400 ring-1 ring-inset ring-gray-500/10 dark:ring-gray-400/20">
                    Fecha dia {{ $creditCard->closing_day }} / Vence dia {{ $creditCard->due_day }}
                </span>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-4 rounded-md bg-green-50 p-4">
                    <p class="text-sm font-medium text-green-800">{{ session('success') }}</p>
                </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Coluna Esquerda: Lista de Faturas -->
                <div class="md:col-span-1 bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg transition-colors">
                    <div class="p-6 border-b border-gray-200 dark:border-gray-700">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Faturas</h3>
                    </div>
                    <div class="divide-y divide-gray-200 dark:divide-gray-700 max-h-[600px] overflow-y-auto">
                        @forelse($invoices as $invoice)
                            <a href="{{ route('credit-cards.show', ['credit_card' => $creditCard, 'invoice_id' => $invoice->id]) }}" 
                               class="block p-4 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors {{ $selectedInvoice?->id === $invoice->id ? 'bg-indigo-50 dark:bg-indigo-900/40 border-l-4 border-indigo-600 dark:border-indigo-500' : '' }}">
                                <div class="flex justify-between items-center mb-2">
                                    <span class="font-medium text-gray-900 dark:text-gray-100">{{ $invoice->referenceLabel() }}</span>
                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium"
                                          style="background-color: {{ $invoice->status->color() }}20; color: {{ $invoice->status->color() }}">
                                        {{ $invoice->status->label() }}
                                    </span>
                                </div>
                                <div class="flex justify-between items-center text-sm">
                                    <span class="text-gray-500 dark:text-gray-400">Vence: {{ $invoice->due_date->format('d/m/Y') }}</span>
                                    <span class="font-semibold text-gray-900 dark:text-gray-100">R$ {{ number_format($invoice->total_amount, 2, ',', '.') }}</span>
                                </div>
                            </a>
                        @empty
                            <div class="p-6 text-center text-sm text-gray-500 dark:text-gray-400">
                                Nenhuma fatura gerada.
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- Coluna Direita: Detalhes da Fatura Selecionada -->
                <div class="md:col-span-2 space-y-6">
                    @if($selectedInvoice)
                        <!-- Resumo da Fatura -->
                        <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg transition-colors">
                            <div class="p-6">
                                <div class="flex flex-col sm:flex-row justify-between sm:items-start mb-6 gap-4">
                                    <div>
                                        <h3 class="text-xl font-bold text-gray-900 dark:text-gray-100">Fatura de {{ $selectedInvoice->referenceLabel() }}</h3>
                                        <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-gray-500 dark:text-gray-400">
                                            <span>Fecha: {{ $selectedInvoice->closing_date->format('d/m/Y') }}</span>
                                            <span>Vence: {{ $selectedInvoice->due_date->format('d/m/Y') }}</span>
                                        </div>
                                    </div>
                                    <div class="text-left sm:text-right">
                                        <p class="text-sm text-gray-500 dark:text-gray-400">Total da Fatura</p>
                                        <p class="text-2xl font-bold text-gray-900 dark:text-gray-100">R$ {{ number_format($selectedInvoice->total_amount, 2, ',', '.') }}</p>
                                    </div>
                                </div>

                                {{-- Collapsible date editor --}}
                                <div x-data="{ open: false }" class="mb-4">
                                    <button type="button" @click="open = !open"
                                            class="inline-flex items-center gap-1.5 text-xs text-gray-400 dark:text-gray-500 hover:text-gray-600 dark:hover:text-gray-300 transition-colors">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        <span x-text="open ? 'Fechar ajuste de datas' : 'Ajustar datas desta fatura'"></span>
                                    </button>

                                    <div x-show="open" x-transition class="mt-3 border border-gray-200 dark:border-gray-700 rounded-lg p-4 bg-gray-50 dark:bg-gray-700/40">
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mb-3">Corrija as datas de fechamento e vencimento desta fatura específica (não afeta o padrão do cartão).</p>
                                        <form method="POST" action="{{ route('credit-cards.invoices.dates', $selectedInvoice) }}"
                                              class="flex flex-col sm:flex-row items-end gap-3">
                                            @csrf
                                            @method('PATCH')
                                            <div class="flex-1 min-w-0">
                                                <x-input-label for="closing_date_edit" value="Data de Fechamento" class="text-xs dark:text-gray-300" />
                                                <x-text-input id="closing_date_edit" name="closing_date" type="date"
                                                              value="{{ $selectedInvoice->closing_date->format('Y-m-d') }}"
                                                              class="mt-1 block w-full text-sm dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100" />
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <x-input-label for="due_date_edit" value="Data de Vencimento" class="text-xs dark:text-gray-300" />
                                                <x-text-input id="due_date_edit" name="due_date" type="date"
                                                              value="{{ $selectedInvoice->due_date->format('Y-m-d') }}"
                                                              class="mt-1 block w-full text-sm dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100" />
                                            </div>
                                            <button type="submit"
                                                    class="flex-shrink-0 inline-flex items-center justify-center px-4 py-2 rounded-md bg-indigo-600 text-xs font-semibold text-white hover:bg-indigo-700 transition w-full sm:w-auto">
                                                Salvar Datas
                                            </button>
                                        </form>
                                    </div>
                                </div>

                                <!-- Ações (Pagar) -->
                                @if(!$selectedInvoice->isPaid() && $selectedInvoice->total_amount > 0)
                                    <div class="border-t border-gray-100 dark:border-gray-700 pt-6">
                                        <form method="POST" action="{{ route('credit-cards.invoices.pay', $selectedInvoice) }}" class="flex items-end gap-4 flex-wrap" onsubmit="return confirm('Confirmar pagamento desta fatura?')">
                                            @csrf
                                            <div class="flex-1 min-w-[150px] max-w-xs">
                                                <x-input-label for="paid_amount" value="Valor Pago (R$)" class="dark:text-gray-300" />
                                                <x-text-input id="paid_amount" name="paid_amount" type="number" step="0.01" value="{{ $selectedInvoice->remainingAmount() }}" class="mt-1 block w-full dark:bg-gray-900 dark:border-gray-700 dark:text-gray-100" required />
                                            </div>
                                            <div class="flex-1 min-w-[200px] max-w-sm">
                                                <x-input-label for="account_id" value="Debitar de qual conta?" class="dark:text-gray-300" />
                                                <select id="account_id" name="account_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" required>
                                                    <option value="">Selecione uma conta...</option>
                                                    @foreach($accounts as $account)
                                                        <option value="{{ $account->id }}">{{ $account->name }} (R$ {{ number_format($account->balance(), 2, ',', '.') }})</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <x-primary-button class="bg-green-600 hover:bg-green-700 w-full sm:w-auto justify-center">
                                                Marcar como Paga
                                            </x-primary-button>
                                        </form>
                                    </div>
                                @elseif($selectedInvoice->isPaid())
                                    <div class="border-t border-gray-100 dark:border-gray-700 pt-6">
                                        <div class="rounded-md bg-green-50 dark:bg-green-900/40 p-4">
                                            <div class="flex">
                                                <div class="flex-shrink-0">
                                                    <svg class="h-5 w-5 text-green-400 dark:text-green-500" viewBox="0 0 20 20" fill="currentColor">
                                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                                    </svg>
                                                </div>
                                                <div class="ml-3">
                                                    <p class="text-sm font-medium text-green-800 dark:text-green-300">
                                                        Fatura paga em sua totalidade (R$ {{ number_format($selectedInvoice->paid_amount, 2, ',', '.') }}).
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Lançamentos da Fatura -->
                        <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg transition-colors">
                            <div class="p-6 border-b border-gray-200 dark:border-gray-700">
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Lançamentos</h3>
                            </div>
                            @if($transactions->isEmpty())
                                <div class="p-6 text-center text-sm text-gray-500 dark:text-gray-400">
                                    Nenhum lançamento nesta fatura (R$ 0,00).
                                </div>
                            @else
                                <div class="overflow-x-auto">
                                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                        <thead class="bg-gray-50 dark:bg-gray-700/50">
                                            <tr>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Data</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Descrição</th>
                                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Valor</th>
                                            </tr>
                                        </thead>
                                        <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                            @foreach($transactions as $tx)
                                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                                        {{ $tx->date->format('d/m/Y') }}
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap">
                                                        <div class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $tx->description }}</div>
                                                        <div class="text-xs text-gray-500 dark:text-gray-400">
                                                            {{ $tx->category?->name ?? 'Sem categoria' }}
                                                            @if($tx->isInstallment())
                                                                &bull; {{ $tx->installmentLabel() }}
                                                            @endif
                                                        </div>
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-medium text-gray-900 dark:text-gray-100">
                                                        R$ {{ number_format($tx->amount, 2, ',', '.') }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg flex items-center justify-center p-12 transition-colors">
                            <div class="text-center">
                                <svg class="mx-auto h-12 w-12 text-gray-400 dark:text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <h3 class="mt-2 text-sm font-semibold text-gray-900 dark:text-gray-100">Selecione uma Fatura</h3>
                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Clique em uma fatura na lista lateral para ver os detalhes e lançamentos.</p>
                            </div>
                        </div>
                    @endif
                </div>

            </div>
        </div>
    </div>
</x-app-layout>
