@php
    $isEdit = !is_null($creditCard);
@endphp

<form method="POST" action="{{ $isEdit ? route('credit-cards.update', $creditCard) : route('credit-cards.store') }}">
    @csrf
    @if($isEdit) @method('PUT') @endif

    <div class="space-y-6">
        <!-- Nome -->
        <div>
            <x-input-label for="name" value="Nome do Cartão" class="dark:text-gray-300" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full dark:bg-gray-900 dark:border-gray-700 dark:text-gray-100"
                          :value="old('name', $creditCard?->name)" required placeholder="Ex: Nubank Roxo, Itaú Platinum" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Bandeira -->
        <div>
            <x-input-label for="flag" value="Bandeira" class="dark:text-gray-300" />
            <select id="flag" name="flag"
                    class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                @foreach($flags as $flag)
                    <option value="{{ $flag->value }}" {{ old('flag', $creditCard?->flag?->value) === $flag->value ? 'selected' : '' }}>
                        {{ $flag->label() }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('flag')" class="mt-2" />
        </div>

        <!-- Últimos 4 dígitos -->
        <div>
            <x-input-label for="last_four_digits" value="Últimos 4 dígitos (opcional)" class="dark:text-gray-300" />
            <x-text-input id="last_four_digits" name="last_four_digits" type="text" class="mt-1 block w-full dark:bg-gray-900 dark:border-gray-700 dark:text-gray-100"
                          :value="old('last_four_digits', $creditCard?->last_four_digits)" maxlength="4" placeholder="1234" />
            <x-input-error :messages="$errors->get('last_four_digits')" class="mt-2" />
        </div>

        <!-- Limite -->
        <div>
            <x-input-label for="credit_limit" value="Limite (R$)" class="dark:text-gray-300" />
            <x-text-input id="credit_limit" name="credit_limit" type="number" step="0.01" class="mt-1 block w-full dark:bg-gray-900 dark:border-gray-700 dark:text-gray-100"
                          :value="old('credit_limit', $creditCard?->credit_limit ?? '0.00')" required />
            <x-input-error :messages="$errors->get('credit_limit')" class="mt-2" />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <!-- Dia do fechamento -->
            <div>
                <x-input-label for="closing_day" value="Dia do Fechamento" class="dark:text-gray-300" />
                <x-text-input id="closing_day" name="closing_day" type="number" min="1" max="31" class="mt-1 block w-full dark:bg-gray-900 dark:border-gray-700 dark:text-gray-100"
                              :value="old('closing_day', $creditCard?->closing_day)" required placeholder="Ex: 15" />
                <x-input-error :messages="$errors->get('closing_day')" class="mt-2" />
            </div>

            <!-- Dia do vencimento -->
            <div>
                <x-input-label for="due_day" value="Dia do Vencimento" class="dark:text-gray-300" />
                <x-text-input id="due_day" name="due_day" type="number" min="1" max="31" class="mt-1 block w-full dark:bg-gray-900 dark:border-gray-700 dark:text-gray-100"
                              :value="old('due_day', $creditCard?->due_day)" required placeholder="Ex: 25" />
                <x-input-error :messages="$errors->get('due_day')" class="mt-2" />
            </div>
        </div>

        <!-- Cor -->
        <div>
            <x-input-label for="color" value="Cor" class="dark:text-gray-300" />
            <div class="mt-1 flex items-center gap-3">
                <input type="color" id="color" name="color"
                       value="{{ old('color', $creditCard?->color ?? '#6366f1') }}"
                       class="h-10 w-14 rounded border border-gray-300 dark:border-gray-700 cursor-pointer" />
                <span class="text-sm text-gray-500 dark:text-gray-400">Cor para identificação visual</span>
            </div>
            <x-input-error :messages="$errors->get('color')" class="mt-2" />
        </div>

        <!-- Ativo -->
        <div class="flex items-center gap-2">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" id="is_active" name="is_active" value="1"
                   class="rounded border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-indigo-600 shadow-sm focus:ring-indigo-500"
                   {{ old('is_active', $creditCard?->is_active ?? true) ? 'checked' : '' }} />
            <x-input-label for="is_active" value="Cartão ativo" class="dark:text-gray-300" />
        </div>

        <!-- Notas -->
        <div>
            <x-input-label for="notes" value="Observações" class="dark:text-gray-300" />
            <textarea id="notes" name="notes" rows="3"
                      class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                      placeholder="Anotações opcionais...">{{ old('notes', $creditCard?->notes) }}</textarea>
            <x-input-error :messages="$errors->get('notes')" class="mt-2" />
        </div>

        <!-- Ações -->
        <div class="flex flex-col sm:flex-row sm:items-center gap-4 pt-2">
            <x-primary-button class="w-full sm:w-auto justify-center">{{ $isEdit ? 'Salvar' : 'Criar Cartão' }}</x-primary-button>
            <a href="{{ route('credit-cards.index') }}" class="w-full sm:w-auto text-center text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200">Cancelar</a>
        </div>
    </div>
</form>
