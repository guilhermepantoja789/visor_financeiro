<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    Parcelamento: {{ $first->description }}
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    {{ $first->installment_total }}x de R$ {{ number_format($first->amount, 2, ',', '.') }}
                    · Total: R$ {{ number_format($totalAmount, 2, ',', '.') }}
                </p>
            </div>
            <a href="{{ route('transactions.index') }}" class="text-sm text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 w-full sm:w-auto text-left sm:text-right">← Voltar</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="rounded-md bg-green-50 dark:bg-green-900/30 p-4">
                    <p class="text-sm font-medium text-green-800 dark:text-green-300">{{ session('success') }}</p>
                </div>
            @endif

            {{-- Batch Edit Form --}}
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6 transition-colors">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Editar Todas as Parcelas</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">Altere a descrição, categoria, notas ou tags de todas as parcelas de uma vez.</p>

                <form method="POST" action="{{ route('transactions.installments.update', $groupId) }}">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="description" value="Descrição" class="dark:text-gray-300" />
                            <x-text-input id="description" name="description" type="text"
                                          class="mt-1 block w-full dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                          :value="$first->description" required />
                            <x-input-error :messages="$errors->get('description')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="category_id" value="Categoria" class="dark:text-gray-300" />
                            <select id="category_id" name="category_id"
                                    class="mt-1 block w-full border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                <option value="">— Sem categoria —</option>
                                @foreach(auth()->user()->categories()->active()->orderBy('name')->get() as $cat)
                                    <option value="{{ $cat->id }}" {{ $first->category_id == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <x-input-label for="notes" value="Observações" class="dark:text-gray-300" />
                            <x-text-input id="notes" name="notes" type="text"
                                          class="mt-1 block w-full dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                          :value="$first->notes" />
                        </div>
                        <div>
                            <x-input-label for="tags" value="Tags (separadas por vírgula)" class="dark:text-gray-300" />
                            <x-text-input id="tags" name="tags" type="text"
                                          class="mt-1 block w-full dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                          :value="is_array($first->tags) ? implode(', ', $first->tags) : ''" />
                        </div>
                    </div>

                    <div class="mt-4 flex items-center gap-4">
                        <x-primary-button>Atualizar Todas</x-primary-button>
                    </div>
                </form>
            </div>

            {{-- Installments Table --}}
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg transition-colors">
                <div class="p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-4 gap-4">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Parcelas</h3>
                        <form method="POST" action="{{ route('transactions.installments.destroy', $groupId) }}"
                              onsubmit="return confirm('Excluir TODAS as {{ $first->installment_total }} parcelas?')" class="w-full sm:w-auto">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex justify-center items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 w-full sm:w-auto">
                                🗑 Excluir Todas
                            </button>
                        </form>
                    </div>

                    <div class="overflow-x-auto -mx-6 sm:mx-0">
                        <div class="inline-block min-w-full align-middle">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700/50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Parcela</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Data</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Valor</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Conta / Cartão</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Status</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($transactions as $txn)
                                @php
                                    $isPast = $txn->date->isPast() || $txn->date->isToday();
                                @endphp
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50 {{ $isPast ? '' : 'opacity-60' }}">
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center rounded-full bg-indigo-100 dark:bg-indigo-900/50 px-2.5 py-0.5 text-xs font-medium text-indigo-800 dark:text-indigo-300">
                                            {{ $txn->installment_number }}/{{ $txn->installment_total }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">
                                        {{ $txn->date->format('d/m/Y') }}
                                    </td>
                                    <td class="px-4 py-3 text-sm text-right font-mono text-gray-900 dark:text-white">
                                        R$ {{ number_format($txn->amount, 2, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">
                                        @if($txn->creditCardInvoice)
                                            🏦 {{ $txn->creditCardInvoice->creditCard->name ?? '—' }}
                                        @elseif($txn->account)
                                            💳 {{ $txn->account->name }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        @if($isPast)
                                            <span class="text-green-600 dark:text-green-400">✓ Vencida</span>
                                        @else
                                            <span class="text-gray-400 dark:text-gray-500">Pendente</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right text-sm space-x-2">
                                        <a href="{{ route('transactions.edit', $txn) }}" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900">Editar</a>
                                        <form method="POST" action="{{ route('transactions.destroy', $txn) }}" class="inline"
                                              onsubmit="return confirm('Excluir apenas esta parcela?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 dark:text-red-400 hover:text-red-900">✕</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-gray-50 dark:bg-gray-700/50">
                            <tr>
                                <td class="px-4 py-3 text-sm font-semibold text-gray-700 dark:text-gray-300" colspan="2">Total</td>
                                <td class="px-4 py-3 text-sm text-right font-mono font-bold text-gray-900 dark:text-white">
                                    R$ {{ number_format($totalAmount, 2, ',', '.') }}
                                </td>
                                <td colspan="3"></td>
                            </tr>
                        </tfoot>
                    </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
