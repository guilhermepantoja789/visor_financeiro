<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Editar Meta: {{ $goal->name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <form method="POST" action="{{ route('goals.update', $goal) }}" class="space-y-6">
                        @csrf
                        @method('PUT')

                        <!-- Nome -->
                        <div>
                            <x-input-label for="name" value="Nome da Meta *" />
                            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name', $goal->name)" required autofocus />
                            <x-input-error :messages="$errors->get('name')" class="mt-2" />
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Target Amount -->
                            <div>
                                <x-input-label for="target_amount" value="Valor Alvo (R$) *" />
                                <x-text-input id="target_amount" class="block mt-1 w-full" type="number" step="0.01" min="0.01" name="target_amount" :value="old('target_amount', $goal->target_amount)" required />
                                <x-input-error :messages="$errors->get('target_amount')" class="mt-2" />
                            </div>

                            <!-- Current Amount (Disabled info) -->
                            <div>
                                <x-input-label value="Saldo Atual (R$)" />
                                <x-text-input disabled class="block mt-1 w-full bg-gray-100 dark:bg-gray-700 text-gray-500" type="text" value="{{ number_format($goal->current_amount, 2, ',', '.') }}" />
                                <p class="text-xs text-gray-500 mt-1">Para adicionar ou retirar saldo, use os botões Guardar/Resgatar na tela inicial da Meta.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <!-- Target Date -->
                            <div>
                                <x-input-label for="target_date" value="Data Alvo (Opcional)" />
                                <x-text-input id="target_date" class="block mt-1 w-full text-gray-500" type="date" name="target_date" :value="old('target_date', $goal->target_date ? \Carbon\Carbon::parse($goal->target_date)->format('Y-m-d') : '')" />
                                <x-input-error :messages="$errors->get('target_date')" class="mt-2" />
                            </div>

                            <!-- Cor -->
                            <div>
                                <x-input-label for="color" value="Cor de Destaque" />
                                <input type="color" id="color" name="color" value="{{ old('color', $goal->color ?? '#6366f1') }}" class="block mt-1 w-full h-10 p-1 border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md shadow-sm cursor-pointer">
                                <x-input-error :messages="$errors->get('color')" class="mt-2" />
                            </div>

                            <!-- Ícone -->
                            <div>
                                <x-input-label for="icon" value="Ícone (Emoji)" />
                                <x-text-input id="icon" class="block mt-1 w-full" type="text" name="icon" :value="old('icon', $goal->icon)" placeholder="Ex: ✈️, 🚗, 🏠" maxlength="5" />
                                <x-input-error :messages="$errors->get('icon')" class="mt-2" />
                            </div>
                        </div>

                        <!-- Notes -->
                        <div>
                            <x-input-label for="notes" value="Anotações" />
                            <textarea id="notes" name="notes" class="block mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm" rows="3">{{ old('notes', $goal->notes) }}</textarea>
                            <x-input-error :messages="$errors->get('notes')" class="mt-2" />
                        </div>

                        <div class="flex items-center justify-end mt-4">
                            <a class="underline text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-100 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 dark:focus:ring-offset-gray-800 mr-4" href="{{ route('goals.index') }}">
                                Cancelar
                            </a>
                            <x-primary-button>
                                Atualizar Meta
                            </x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
