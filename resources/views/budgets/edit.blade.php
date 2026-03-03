<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Editar Orçamento</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg transition-colors">
                <div class="p-6">
                    @include('budgets._form', ['budget' => $budget, 'year' => $budget->year, 'month' => $budget->month])
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
