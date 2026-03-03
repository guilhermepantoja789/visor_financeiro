@php
    $isEdit = !is_null($account);
@endphp

<form method="POST" action="{{ $isEdit ? route('accounts.update', $account) : route('accounts.store') }}">
    @csrf
    @if($isEdit) @method('PUT') @endif

    <div class="space-y-6">
        <!-- Nome -->
        <div>
            <x-input-label for="name" value="Nome" class="dark:text-gray-300" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full dark:bg-gray-900 dark:border-gray-700 dark:text-gray-100"
                          :value="old('name', $account?->name)" required placeholder="Ex: Nubank, Itaú C/C" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Tipo -->
        <div>
            <x-input-label for="type" value="Tipo" class="dark:text-gray-300" />
            <select id="type" name="type"
                    class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                @foreach($types as $type)
                    <option value="{{ $type->value }}" {{ old('type', $account?->type?->value) === $type->value ? 'selected' : '' }}>
                        {{ $type->label() }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('type')" class="mt-2" />
        </div>

        <!-- Saldo Inicial -->
        <div>
            <x-input-label for="initial_balance" value="Saldo Inicial (R$)" class="dark:text-gray-300" />
            <x-text-input id="initial_balance" name="initial_balance" type="number" step="0.01" class="mt-1 block w-full dark:bg-gray-900 dark:border-gray-700 dark:text-gray-100"
                          :value="old('initial_balance', $account?->initial_balance ?? '0.00')" required />
            <x-input-error :messages="$errors->get('initial_balance')" class="mt-2" />
        </div>

        <!-- Cor -->
        <div>
            <x-input-label for="color" value="Cor" class="dark:text-gray-300" />
            <div class="mt-1 flex items-center gap-3">
                <input type="color" id="color" name="color"
                       value="{{ old('color', $account?->color ?? '#6366f1') }}"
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
                   {{ old('is_active', $account?->is_active ?? true) ? 'checked' : '' }} />
            <x-input-label for="is_active" value="Conta ativa" class="dark:text-gray-300" />
        </div>

        <!-- Notas -->
        <div>
            <x-input-label for="notes" value="Observações" class="dark:text-gray-300" />
            <textarea id="notes" name="notes" rows="3"
                      class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                      placeholder="Anotações opcionais...">{{ old('notes', $account?->notes) }}</textarea>
            <x-input-error :messages="$errors->get('notes')" class="mt-2" />
        </div>

        <!-- Ações -->
        <div class="flex flex-col sm:flex-row sm:items-center gap-4 pt-2">
            <x-primary-button class="w-full sm:w-auto justify-center">{{ $isEdit ? 'Salvar' : 'Criar Conta' }}</x-primary-button>
            <a href="{{ route('accounts.index') }}" class="w-full sm:w-auto text-center text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200">Cancelar</a>
        </div>
    </div>
</form>
