@php
    $isEdit = !is_null($category);
@endphp

<form method="POST" action="{{ $isEdit ? route('categories.update', $category) : route('categories.store') }}">
    @csrf
    @if($isEdit) @method('PUT') @endif

    <div class="space-y-6">
        <!-- Nome -->
        <div>
            <x-input-label for="name" value="Nome" class="dark:text-gray-300" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full dark:bg-gray-900 dark:border-gray-700 dark:text-gray-100"
                          :value="old('name', $category?->name)" required placeholder="Ex: Alimentação, Salário" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Tipo -->
        <div>
            <x-input-label for="type" value="Tipo" class="dark:text-gray-300" />
            <select id="type" name="type"
                    class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                @foreach($types as $type)
                    <option value="{{ $type->value }}" {{ old('type', $category?->type?->value) === $type->value ? 'selected' : '' }}>
                        {{ $type->label() }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('type')" class="mt-2" />
        </div>

        <!-- Categoria Pai -->
        <div>
            <x-input-label for="parent_id" value="Categoria Pai (opcional)" class="dark:text-gray-300" />
            <select id="parent_id" name="parent_id"
                    class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                <option value="">— Nenhuma (categoria raiz) —</option>
                @foreach($parentCategories as $parent)
                    <option value="{{ $parent->id }}" {{ old('parent_id', $category?->parent_id) == $parent->id ? 'selected' : '' }}>
                        {{ $parent->name }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('parent_id')" class="mt-2" />
        </div>

        <!-- Cor -->
        <div>
            <x-input-label for="color" value="Cor" class="dark:text-gray-300" />
            <div class="mt-1 flex items-center gap-3">
                <input type="color" id="color" name="color"
                       value="{{ old('color', $category?->color ?? '#6366f1') }}"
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
                   {{ old('is_active', $category?->is_active ?? true) ? 'checked' : '' }} />
            <x-input-label for="is_active" value="Categoria ativa" class="dark:text-gray-300" />
        </div>

        <!-- Ações -->
        <div class="flex flex-col sm:flex-row sm:items-center gap-4 pt-2">
            <x-primary-button class="w-full sm:w-auto justify-center">{{ $isEdit ? 'Salvar' : 'Criar Categoria' }}</x-primary-button>
            <a href="{{ route('categories.index') }}" class="w-full sm:w-auto text-center text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200">Cancelar</a>
        </div>
    </div>
</form>
