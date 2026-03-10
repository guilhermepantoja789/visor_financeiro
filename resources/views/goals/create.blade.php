<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Nova Meta Financeira') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <form method="POST" action="{{ route('goals.store') }}" class="space-y-6">
                        @csrf

                        <!-- Nome -->
                        <div>
                            <x-input-label for="name" value="Nome da Meta *" />
                            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus placeholder="Ex: Viagem para a Europa" />
                            <x-input-error :messages="$errors->get('name')" class="mt-2" />
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Target Amount -->
                            <div>
                                <x-input-label for="target_amount" value="Valor Alvo (R$) *" />
                                <x-text-input id="target_amount" class="block mt-1 w-full" type="number" step="0.01" min="0.01" name="target_amount" :value="old('target_amount')" required placeholder="Ex: 15000.00" />
                                <x-input-error :messages="$errors->get('target_amount')" class="mt-2" />
                            </div>

                            <!-- Current Amount -->
                            <div>
                                <x-input-label for="current_amount" value="Saldo Inicial (R$)" />
                                <x-text-input id="current_amount" class="block mt-1 w-full" type="number" step="0.01" min="0" name="current_amount" :value="old('current_amount', '0.00')" />
                                <p class="text-xs text-gray-500 mt-1">Se você já tem um valor guardado para esta meta.</p>
                                <x-input-error :messages="$errors->get('current_amount')" class="mt-2" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <!-- Target Date -->
                            <div>
                                <x-input-label for="target_date" value="Data Alvo (Opcional)" />
                                <x-text-input id="target_date" class="block mt-1 w-full text-gray-500" type="date" name="target_date" :value="old('target_date')" />
                                <x-input-error :messages="$errors->get('target_date')" class="mt-2" />
                            </div>

                            <!-- Cor -->
                            <div>
                                <x-input-label for="color" value="Cor de Destaque" />
                                <input type="color" id="color" name="color" value="{{ old('color', '#6366f1') }}" class="block mt-1 w-full h-10 p-1 border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md shadow-sm cursor-pointer">
                                <x-input-error :messages="$errors->get('color')" class="mt-2" />
                            </div>

                            <!-- Ícone -->
                            <div>
                                <x-input-label for="icon" value="Ícone (Emoji)" />
                                <x-text-input id="icon" class="block mt-1 w-full" type="text" name="icon" :value="old('icon')" placeholder="Ex: ✈️, 🚗, 🏠" maxlength="5" />
                                <x-input-error :messages="$errors->get('icon')" class="mt-2" />
                            </div>
                        </div>

                        <!-- Notes -->
                        <div>
                            <x-input-label for="notes" value="Anotações" />
                            <textarea id="notes" name="notes" class="block mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm" rows="3" placeholder="Em qual banco está esse dinheiro? Quais os detalhes dessa meta?">{{ old('notes') }}</textarea>
                            <x-input-error :messages="$errors->get('notes')" class="mt-2" />
                        </div>

                        <div class="flex items-center justify-end mt-4">
                            <a class="underline text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-100 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 dark:focus:ring-offset-gray-800 mr-4" href="{{ route('goals.index') }}">
                                Cancelar
                            </a>
                            <x-primary-button>
                                Salvar Meta
                            </x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
