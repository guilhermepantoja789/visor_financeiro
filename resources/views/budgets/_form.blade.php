@php
    $isEdit = !is_null($budget);
    $months = [
        1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março',
        4 => 'Abril', 5 => 'Maio', 6 => 'Junho',
        7 => 'Julho', 8 => 'Agosto', 9 => 'Setembro',
        10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro',
    ];
@endphp

<form method="POST" action="{{ $isEdit ? route('budgets.update', $budget) : route('budgets.store') }}">
    @csrf
    @if($isEdit) @method('PUT') @endif

    <div class="space-y-6">
        <!-- Categoria -->
        <div>
            <x-input-label for="category_id" value="Categoria de Despesa (opcional)" class="dark:text-gray-300" />
            <select id="category_id" name="category_id"
                    class="mt-1 block w-full border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                <option value="">— Sem categoria —</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ old('category_id', $budget?->category_id) == $cat->id ? 'selected' : '' }}>
                        {{ $cat->name }}
                    </option>
                    @foreach($cat->children as $sub)
                        <option value="{{ $sub->id }}" {{ old('category_id', $budget?->category_id) == $sub->id ? 'selected' : '' }}>
                            &nbsp;&nbsp;&nbsp;↳ {{ $sub->name }}
                        </option>
                    @endforeach
                @endforeach
            </select>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Vincule a uma categoria para calcular automaticamente os gastos.</p>
            <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
        </div>

        <!-- Nome -->
        <div>
            <x-input-label for="name" value="Nome do Orçamento" class="dark:text-gray-300" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                          :value="old('name', $budget?->name)" required placeholder="Ex: Alimentação, Lazer, Total Mensal" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Valor Limite -->
        <div>
            <x-input-label for="amount" value="Limite (R$)" class="dark:text-gray-300" />
            <x-text-input id="amount" name="amount" type="number" step="0.01" min="0.01"
                          class="mt-1 block w-full dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                          :value="old('amount', $budget?->amount)" required placeholder="Ex: 1500.00" />
            <x-input-error :messages="$errors->get('amount')" class="mt-2" />
        </div>

        <!-- Mês / Ano -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <x-input-label for="month" value="Mês" class="dark:text-gray-300" />
                <select id="month" name="month"
                        class="mt-1 block w-full border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                    @foreach($months as $num => $label)
                        <option value="{{ $num }}" {{ old('month', $budget?->month ?? $month) == $num ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('month')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="year" value="Ano" class="dark:text-gray-300" />
                <x-text-input id="year" name="year" type="number" min="2020" max="2099"
                              class="mt-1 block w-full dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                              :value="old('year', $budget?->year ?? $year)" required />
                <x-input-error :messages="$errors->get('year')" class="mt-2" />
            </div>
        </div>

        @if($isEdit)
            <!-- Ativo -->
            <div class="flex items-center gap-2">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" id="is_active" name="is_active" value="1"
                       class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 shadow-sm focus:ring-indigo-500"
                       {{ old('is_active', $budget->is_active) ? 'checked' : '' }} />
                <x-input-label for="is_active" value="Orçamento ativo" class="dark:text-gray-300" />
            </div>
        @endif

        <!-- Ações -->
        <div class="flex flex-col sm:flex-row sm:items-center gap-4 pt-2">
            <x-primary-button class="w-full sm:w-auto justify-center">{{ $isEdit ? 'Salvar' : 'Criar Orçamento' }}</x-primary-button>
            <a href="{{ route('budgets.index', ['year' => $year, 'month' => $month]) }}" class="w-full sm:w-auto text-center text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200">Cancelar</a>
        </div>
    </div>
</form>
