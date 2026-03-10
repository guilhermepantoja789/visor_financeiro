<x-app-layout>
    <div x-data="{ selectedTrans: [], allSelected: false, toggleAll() { this.allSelected = !this.allSelected; if(this.allSelected) { this.selectedTrans = Array.from(document.querySelectorAll('.trans-checkbox')).map(cb => cb.value); } else { this.selectedTrans = []; } } }">
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Transações</h2>
            <a href="{{ route('transactions.create') }}"
               class="inline-flex justify-center items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150 w-full sm:w-auto">
                + Nova Transação
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-4 rounded-md bg-green-50 p-4">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-green-400" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-green-800">{{ session('success') }}</p>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Filtros -->
            <div class="mb-6 bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-4 transition-colors">
                <form method="GET" action="{{ route('transactions.index') }}">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <!-- Busca -->
                        <div>
                            <x-input-label for="search" value="Buscar" class="dark:text-gray-300" />
                            <x-text-input id="search" name="search" type="text" class="mt-1 block w-full text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-gray-100"
                                          value="{{ $filters['search'] ?? '' }}" placeholder="Descrição..." />
                        </div>

                        <!-- Tipo -->
                        <div>
                            <x-input-label for="type" value="Tipo" class="dark:text-gray-300" />
                            <select id="type" name="type" class="mt-1 block w-full text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                <option value="">Todos</option>
                                @foreach($types as $type)
                                    <option value="{{ $type->value }}" {{ ($filters['type'] ?? '') === $type->value ? 'selected' : '' }}>
                                        {{ $type->label() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Conta -->
                        <div>
                            <x-input-label for="account_id" value="Conta" class="dark:text-gray-300" />
                            <select id="account_id" name="account_id" class="mt-1 block w-full text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                <option value="">Todas</option>
                                @foreach($accounts as $account)
                                    <option value="{{ $account->id }}" {{ ($filters['account_id'] ?? '') == $account->id ? 'selected' : '' }}>
                                        {{ $account->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Categoria -->
                        <div>
                            <x-input-label for="category_id" value="Categoria" class="dark:text-gray-300" />
                            <select id="category_id" name="category_id" class="mt-1 block w-full text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                <option value="">Todas</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ ($filters['category_id'] ?? '') == $cat->id ? 'selected' : '' }}>
                                        {{ $cat->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Tag -->
                        <div>
                            <x-input-label for="tag" value="Tag" class="dark:text-gray-300" />
                            <x-text-input id="tag" name="tag" type="text" class="mt-1 block w-full text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-gray-100"
                                          value="{{ $filters['tag'] ?? '' }}" placeholder="Ex: lazer" />
                        </div>

                        <!-- Período De -->
                        <div>
                            <x-input-label for="date_from" value="De" class="dark:text-gray-300" />
                            <x-text-input id="date_from" name="date_from" type="date" class="mt-1 block w-full text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-gray-100"
                                          value="{{ $filters['date_from'] ?? '' }}" />
                        </div>

                        <!-- Período Até -->
                        <div>
                            <x-input-label for="date_to" value="Até" class="dark:text-gray-300" />
                            <x-text-input id="date_to" name="date_to" type="date" class="mt-1 block w-full text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-gray-100"
                                          value="{{ $filters['date_to'] ?? '' }}" />
                        </div>

                        <!-- Botão Filtrar -->
                        <div class="flex items-end">
                            <x-primary-button class="w-full justify-center !py-2.5">
                                <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                                Filtrar
                            </x-primary-button>
                        </div>
                    </div>

                    <!-- Atalhos rápidos de período -->
                    <div class="flex flex-wrap items-center gap-2 mt-3 pt-3 border-t border-gray-100 dark:border-gray-700">
                        @php
                            $startOfThisMonth = \Carbon\Carbon::now()->startOfMonth()->format('Y-m-d');
                            $endOfThisMonth = \Carbon\Carbon::now()->endOfMonth()->format('Y-m-d');
                            $startOfLastMonth = \Carbon\Carbon::now()->subMonth()->startOfMonth()->format('Y-m-d');
                            $endOfLastMonth = \Carbon\Carbon::now()->subMonth()->endOfMonth()->format('Y-m-d');
                        @endphp
                        <span class="text-xs text-gray-500 dark:text-gray-400 mr-1">Atalhos:</span>
                        <button type="button" onclick="document.getElementById('date_from').value='{{ $startOfThisMonth }}'; document.getElementById('date_to').value='{{ $endOfThisMonth }}'; this.closest('form').submit();" class="text-xs bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 py-1 px-3 rounded-full transition">Mês Atual</button>
                        <button type="button" onclick="document.getElementById('date_from').value='{{ $startOfLastMonth }}'; document.getElementById('date_to').value='{{ $endOfLastMonth }}'; this.closest('form').submit();" class="text-xs bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 py-1 px-3 rounded-full transition">Mês Anterior</button>

                        @if(!empty($filters))
                            <a href="{{ route('transactions.index', ['clear' => 1]) }}" class="text-xs text-red-600 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300 ml-auto flex items-center">✕ Limpar todos os filtros</a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Bulk Actions Banner (Alpine/Blade) -->
            <div x-show="selectedTrans.length > 0" x-cloak class="mb-4 bg-indigo-50 dark:bg-indigo-900/40 border border-indigo-200 dark:border-indigo-800 rounded-lg p-4 flex flex-col sm:flex-row items-center justify-between gap-4 transition-all" style="display: none;">
                <div class="text-indigo-800 dark:text-indigo-200 font-medium text-sm">
                    <span x-text="selectedTrans.length"></span> transações selecionadas
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" x-data="" x-on:click.prevent="$dispatch('open-modal', 'bulk-categorize-modal')" class="inline-flex items-center px-3 py-1.5 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-300 uppercase tracking-widest shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700">
                        Categorizar
                    </button>

                    <form action="{{ route('transactions.bulk-delete') }}" method="POST" onsubmit="return confirm('Tem certeza que deseja excluir as transações selecionadas? Isso não pode ser desfeito.');" class="inline">
                        @csrf
                        <template x-for="id in selectedTrans" :key="id">
                            <input type="hidden" name="transaction_ids[]" :value="id">
                        </template>
                        <button type="submit" class="inline-flex items-center px-3 py-1.5 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest shadow-sm hover:bg-red-500">
                            Excluir Selecionadas
                        </button>
                    </form>
                </div>
            </div>

            <!-- Bulk Categorize Modal -->
            <x-modal name="bulk-categorize-modal" focusable>
                <form method="post" action="{{ route('transactions.bulk-categorize') }}" class="p-6">
                    @csrf
                    <template x-for="id in selectedTrans" :key="'cat-'+id">
                        <input type="hidden" name="transaction_ids[]" :value="id">
                    </template>
                    
                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        Categorizar <span x-text="selectedTrans.length"></span> transação(ões)
                    </h2>

                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        Selecione a categoria que deseja aplicar a todas as transações selecionadas.
                    </p>

                    <div class="mt-6">
                        <x-input-label for="bulk_category_id" value="Nova Categoria" />
                        <select id="bulk_category_id" name="category_id" required class="mt-1 block w-full text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                            <option value="">Selecione...</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mt-6 flex justify-end">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            Cancelar
                        </x-secondary-button>

                        <x-primary-button class="ms-3">
                            Aplicar Categoria
                        </x-primary-button>
                    </div>
                </form>
            </x-modal>

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg transition-colors">
                @if($transactions->isEmpty())
                    <div class="p-12 text-center">
                        <svg class="mx-auto h-12 w-12 text-gray-400 dark:text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <h3 class="mt-2 text-sm font-semibold text-gray-900 dark:text-gray-100">Nenhuma transação</h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Registre sua primeira transação.</p>
                        <div class="mt-6">
                            <a href="{{ route('transactions.create') }}"
                               class="inline-flex justify-center items-center rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 w-full sm:w-auto">
                                + Nova Transação
                            </a>
                        </div>
                    </div>
                @else
                    <div class="overflow-x-auto -mx-4 sm:mx-0">
                        <div class="inline-block min-w-full align-middle">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700/50">
                            <tr>
                                <th class="px-4 py-3 text-left w-10">
                                    <input type="checkbox" @click="toggleAll" :checked="allSelected" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500 dark:bg-gray-900 dark:border-gray-700 cursor-pointer">
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Data</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Descrição</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Categoria</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Conta / Cartão</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Valor</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($transactions as $transaction)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors" :class="selectedTrans.includes('{{ $transaction->id }}') ? 'bg-indigo-50 dark:bg-indigo-900/20' : ''">
                                    <td class="px-4 py-4 whitespace-nowrap">
                                        <input type="checkbox" x-model="selectedTrans" value="{{ $transaction->id }}" class="trans-checkbox rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500 dark:bg-gray-900 dark:border-gray-700 cursor-pointer">
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                        {{ $transaction->date->format('d/m/Y') }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $transaction->description }}</div>
                                        <div class="flex items-center gap-2 mt-0.5">
                                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium"
                                                  style="background-color: {{ $transaction->type->color() }}20; color: {{ $transaction->type->color() }}">
                                                {{ $transaction->type->label() }}
                                            </span>
                                            @if($transaction->isTransfer())
                                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/50 dark:text-blue-300" title="Transferência">
                                                    ⇆ Transf.
                                                </span>
                                            @endif
                                            @if($transaction->isInstallment())
                                                <a href="{{ route('transactions.installments.show', $transaction->installment_group_id) }}"
                                                   class="text-xs text-indigo-500 hover:text-indigo-700" title="Ver todas as parcelas">
                                                    {{ $transaction->installmentLabel() }} →
                                                </a>
                                            @endif
                                            @if($transaction->is_recurring)
                                                <span class="text-xs text-gray-400 dark:text-gray-500">🔄</span>
                                            @endif
                                        </div>
                                        @if($transaction->tags)
                                            <div class="flex flex-wrap items-center gap-1 mt-1.5">
                                                @foreach($transaction->tags as $tag)
                                                    <a href="{{ route('transactions.index', array_merge(request()->query(), ['tag' => $tag])) }}"
                                                       class="inline-flex items-center rounded-md bg-gray-100 dark:bg-gray-700 px-2 py-0.5 text-xs font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                                                        #{{ $tag }}
                                                    </a>
                                                @endforeach
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                        @if($transaction->category)
                                            <div class="flex items-center">
                                                @if($transaction->category->color)
                                                    <span class="w-2 h-2 rounded-full mr-2 flex-shrink-0" style="background-color: {{ $transaction->category->color }}"></span>
                                                @endif
                                                {{ $transaction->category->name }}
                                            </div>
                                        @else
                                            <span class="text-gray-300 dark:text-gray-600">—</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                        @if($transaction->account)
                                            {{ $transaction->account->name }}
                                        @elseif($transaction->creditCardInvoice?->creditCard)
                                            💳 {{ $transaction->creditCardInvoice->creditCard->name }}
                                        @else
                                            <span class="text-gray-300 dark:text-gray-600">—</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono {{ $transaction->isIncome() ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                                        {{ $transaction->isIncome() ? '+' : '-' }} R$ {{ number_format($transaction->amount, 2, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                        <a href="{{ route('transactions.edit', $transaction) }}" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300 mr-2">Editar</a>
                                        @if($transaction->isInstallment())
                                            <a href="{{ route('transactions.installments.show', $transaction->installment_group_id) }}"
                                               class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300 mr-2" title="Ver grupo">📊</a>
                                        @endif
                                        <form method="POST" action="{{ route('transactions.destroy', $transaction) }}" class="inline" onsubmit="return confirm('Excluir esta transação?{{ $transaction->isTransfer() ? ' A contrapartida na outra conta também será excluída.' : '' }}')">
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

                    <!-- Paginação -->
                    <div class="p-4 border-t border-gray-200 dark:border-gray-700">
                        {{ $transactions->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
    </div>
</x-app-layout>
