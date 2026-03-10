<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ __('Metas Financeiras') }}
            </h2>
            <a href="{{ route('goals.create') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 dark:bg-indigo-500 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 dark:hover:bg-indigo-600 focus:bg-indigo-700 dark:focus:bg-indigo-600 active:bg-indigo-900 dark:active:bg-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition ease-in-out duration-150">
                Nova Meta
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            
            @if(session('success'))
                <div x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 3000)" class="bg-green-100 dark:bg-green-900 border border-green-400 dark:border-green-600 text-green-700 dark:text-green-300 px-4 py-3 rounded relative" role="alert">
                    <span class="block sm:inline">{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 5000)" class="bg-red-100 dark:bg-red-900 border border-red-400 dark:border-red-600 text-red-700 dark:text-red-300 px-4 py-3 rounded relative" role="alert">
                    <span class="block sm:inline">{{ session('error') }}</span>
                </div>
            @endif

            @if($goals->isEmpty())
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900 dark:text-gray-100 text-center">
                        <svg class="mx-auto h-12 w-12 text-gray-400 dark:text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z" />
                        </svg>
                        <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-gray-100">Nenhuma meta encontrada</h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Comece criando sua primeira meta financeira para organizar seus objetivos.</p>
                        <div class="mt-6">
                            <a href="{{ route('goals.create') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 dark:bg-indigo-500 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition ease-in-out duration-150">
                                Criar Meta Livre
                            </a>
                        </div>
                    </div>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($goals as $goal)
                        <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg flex flex-col transition-colors border-t-4" style="border-top-color: {{ $goal->color ?? '#6366f1' }}">
                            <div class="p-6 flex-grow">
                                <div class="flex justify-between items-start mb-4">
                                    <div class="flex items-center">
                                        @if($goal->icon)
                                            <span class="text-3xl mr-3">{{ $goal->icon }}</span>
                                        @endif
                                        <h3 class="text-xl font-bold text-gray-900 dark:text-white">{{ $goal->name }}</h3>
                                    </div>
                                    <div x-data="{ open: false }" class="relative">
                                        <button @click="open = !open" @click.away="open = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 focus:outline-none">
                                            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                                <path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z" />
                                            </svg>
                                        </button>
                                        <div x-show="open" x-transition class="absolute right-0 mt-2 w-48 bg-white dark:bg-gray-700 rounded-md shadow-lg py-1 z-10 border border-gray-200 dark:border-gray-600" style="display: none;">
                                            <a href="{{ route('goals.edit', $goal) }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-600">Editar</a>
                                            <form action="{{ route('goals.destroy', $goal) }}" method="POST" onsubmit="return confirm('Tem certeza que deseja excluir esta meta? O histórico de depósitos será mantido atrelado às transações, mas a meta sumirá daqui.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="block w-full text-left px-4 py-2 text-sm text-red-600 dark:text-red-400 hover:bg-gray-100 dark:hover:bg-gray-600">Excluir</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-5">
                                    <div class="flex justify-between items-end mb-1">
                                        <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Progresso</span>
                                        <span class="text-lg font-bold text-gray-900 dark:text-white">{{ $goal->progressPercentage() }}%</span>
                                    </div>
                                    <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2.5">
                                        <div class="h-2.5 rounded-full" style="width: {{ $goal->progressPercentage() }}%; background-color: {{ $goal->color ?? '#6366f1' }}"></div>
                                    </div>
                                </div>

                                <div class="flex justify-between text-sm mb-2">
                                    <span class="text-gray-500 dark:text-gray-400">Acumulado:</span>
                                    <span class="font-semibold text-gray-900 dark:text-white">R$ {{ number_format($goal->current_amount, 2, ',', '.') }}</span>
                                </div>
                                <div class="flex justify-between text-sm mb-4">
                                    <span class="text-gray-500 dark:text-gray-400">Objetivo:</span>
                                    <span class="font-semibold text-gray-900 dark:text-white">R$ {{ number_format($goal->target_amount, 2, ',', '.') }}</span>
                                </div>

                                @if($goal->target_date)
                                    @php
                                        $isOverdue = \Carbon\Carbon::parse($goal->target_date)->isPast() && $goal->progressPercentage() < 100;
                                    @endphp
                                    <div class="flex items-center text-xs {{ $isOverdue ? 'text-red-500 dark:text-red-400 font-semibold' : 'text-gray-500 dark:text-gray-400' }}">
                                        <svg class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                        Prazo: {{ \Carbon\Carbon::parse($goal->target_date)->translatedFormat('d \d\e F, Y') }}
                                        @if($isOverdue)
                                            <span class="ml-1">(Atrasada)</span>
                                        @endif
                                    </div>
                                @endif
                                
                                @if($goal->notes)
                                    <div class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-700 text-xs text-gray-500 dark:text-gray-400 line-clamp-2">
                                        {{ $goal->notes }}
                                    </div>
                                @endif
                            </div>

                            <div class="bg-gray-50 dark:bg-gray-700/50 px-6 py-4 border-t border-gray-100 dark:border-gray-700 flex justify-between gap-3">
                                <button type="button" x-data="" @click.prevent="$dispatch('open-modal', 'withdraw-modal-{{ $goal->id }}')" class="flex-1 text-center py-2 px-4 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 dark:focus:ring-offset-gray-900 transition">
                                    Resgatar
                                </button>
                                <button type="button" x-data="" @click.prevent="$dispatch('open-modal', 'deposit-modal-{{ $goal->id }}')" class="flex-1 text-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 dark:focus:ring-offset-gray-900 transition">
                                    Guardar
                                </button>
                            </div>
                        </div>

                        <!-- Deposit Modal -->
                        <x-modal name="deposit-modal-{{ $goal->id }}" focusable>
                            <form method="post" action="{{ route('goals.deposit', $goal) }}" class="p-6">
                                @csrf
                                <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                                    Adicionar saldo à meta: {{ $goal->name }}
                                </h2>

                                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                                    Informe o valor que deseja somar ao progresso desta meta. Lembre-se, este valor é apenas controle visual e não afeta o saldo de suas contas bancárias aqui no sistema.
                                </p>

                                <div class="mt-6">
                                    <x-input-label for="amount_{{ $goal->id }}" value="Valor a Adicionar (R$)" />
                                    <x-text-input id="amount_{{ $goal->id }}" name="amount" type="number" step="0.01" min="0.01" class="mt-1 block w-3/4" required autofocus />
                                    <x-input-error :messages="$errors->get('amount')" class="mt-2" />
                                </div>

                                <div class="mt-6 flex justify-end">
                                    <x-secondary-button x-on:click="$dispatch('close')">
                                        Cancelar
                                    </x-secondary-button>

                                    <x-primary-button class="ms-3">
                                        Adicionar Saldo
                                    </x-primary-button>
                                </div>
                            </form>
                        </x-modal>

                        <!-- Withdraw Modal -->
                        <x-modal name="withdraw-modal-{{ $goal->id }}" focusable>
                            <form method="post" action="{{ route('goals.withdraw', $goal) }}" class="p-6">
                                @csrf
                                <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                                    Resgatar saldo da meta: {{ $goal->name }}
                                </h2>

                                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                                    Informe o valor que deseja retirar do progresso desta meta. O saldo atual é de R$ {{ number_format($goal->current_amount, 2, ',', '.') }}.
                                </p>

                                <div class="mt-6">
                                    <x-input-label for="amount_withdraw_{{ $goal->id }}" value="Valor a Retirar (R$)" />
                                    <x-text-input id="amount_withdraw_{{ $goal->id }}" name="amount" type="number" step="0.01" min="0.01" max="{{ $goal->current_amount }}" class="mt-1 block w-3/4" required autofocus />
                                    <x-input-error :messages="$errors->get('amount')" class="mt-2" />
                                </div>

                                <div class="mt-6 flex justify-end">
                                    <x-secondary-button x-on:click="$dispatch('close')">
                                        Cancelar
                                    </x-secondary-button>

                                    <x-danger-button class="ms-3">
                                        Retirar Saldo
                                    </x-danger-button>
                                </div>
                            </form>
                        </x-modal>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
