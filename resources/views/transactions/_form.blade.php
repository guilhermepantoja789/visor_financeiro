@php
    $isEdit = !is_null($transaction);
@endphp

<form method="POST" action="{{ $isEdit ? route('transactions.update', $transaction) : route('transactions.store') }}" x-data="{
    paymentMethod: '{{ old('credit_card_id', $transaction?->creditCardInvoice ? 'credit_card' : 'account') }}' === 'credit_card' ? 'credit_card' : 'account',
    transactionType: '{{ old('type', $transaction?->type?->value ?? 'expense') }}'
}">
    @csrf
    @if($isEdit) @method('PUT') @endif

    <div class="space-y-6">
        <!-- Tipo -->
        <div>
            <x-input-label for="type" value="Tipo" class="dark:text-gray-300" />
            <select id="type" name="type" x-model="transactionType" @change="document.getElementById('category_id').value = ''"
                    class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                @foreach($types as $type)
                    <option value="{{ $type->value }}">
                        {{ $type->label() }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('type')" class="mt-2" />
        </div>

        <!-- Descrição -->
        <div>
            <x-input-label for="description" value="Descrição" class="dark:text-gray-300" />
            <x-text-input id="description" name="description" type="text" class="mt-1 block w-full dark:bg-gray-900 dark:border-gray-700 dark:text-gray-100"
                          :value="old('description', $transaction?->description)" required
                          placeholder="Ex: Supermercado, Salário, Netflix" />
            <x-input-error :messages="$errors->get('description')" class="mt-2" />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <!-- Valor -->
            <div>
                <x-input-label for="amount" value="Valor (R$)" class="dark:text-gray-300" />
                <x-text-input id="amount" name="amount" type="number" step="0.01" min="0.01"
                              class="mt-1 block w-full dark:bg-gray-900 dark:border-gray-700 dark:text-gray-100"
                              :value="old('amount', $transaction?->amount)" required />
                <x-input-error :messages="$errors->get('amount')" class="mt-2" />
            </div>

            <!-- Data -->
            <div>
                <x-input-label for="date" value="Data" class="dark:text-gray-300" />
                <x-text-input id="date" name="date" type="date" class="mt-1 block w-full dark:bg-gray-900 dark:border-gray-700 dark:text-gray-100"
                              :value="old('date', $transaction?->date?->format('Y-m-d') ?? now()->format('Y-m-d'))" required />
                <x-input-error :messages="$errors->get('date')" class="mt-2" />
            </div>
        </div>

        <!-- Categoria -->
        <div>
            <x-input-label for="category_id" value="Categoria" class="dark:text-gray-300" />
            <select id="category_id" name="category_id"
                    class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                <option value="">— Sem categoria —</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" 
                            x-show="transactionType === '{{ $cat->type->value }}'"
                            {{ old('category_id', $transaction?->category_id) == $cat->id ? 'selected' : '' }}>
                        {{ $cat->fullName() }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
        </div>

        <!-- Meio de pagamento -->
        <div>
            <x-input-label value="Meio de Pagamento" class="dark:text-gray-300" />
            <div class="mt-2 flex gap-4">
                <label class="inline-flex items-center">
                    <input type="radio" name="payment_method" value="account" x-model="paymentMethod"
                           class="text-indigo-600 border-gray-300 dark:border-gray-700 dark:bg-gray-900 focus:ring-indigo-500" />
                    <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Conta</span>
                </label>
                <label class="inline-flex items-center">
                    <input type="radio" name="payment_method" value="credit_card" x-model="paymentMethod"
                           class="text-indigo-600 border-gray-300 dark:border-gray-700 dark:bg-gray-900 focus:ring-indigo-500" />
                    <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Cartão de Crédito</span>
                </label>
            </div>
        </div>

        <!-- Conta -->
        <div x-show="paymentMethod === 'account'" x-transition>
            <x-input-label for="account_id" value="Conta" class="dark:text-gray-300" />
            <select id="account_id" name="account_id"
                    class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                <option value="">— Selecione —</option>
                @foreach($accounts as $account)
                    <option value="{{ $account->id }}" {{ old('account_id', $transaction?->account_id) == $account->id ? 'selected' : '' }}>
                        {{ $account->name }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('account_id')" class="mt-2" />
        </div>

        <!-- Cartão de Crédito -->
        <div x-show="paymentMethod === 'credit_card'" x-transition>
            <x-input-label for="credit_card_id" value="Cartão de Crédito" class="dark:text-gray-300" />
            <select id="credit_card_id" name="credit_card_id"
                    class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                <option value="">— Selecione —</option>
                @foreach($creditCards as $card)
                    <option value="{{ $card->id }}" {{ old('credit_card_id', $transaction?->creditCardInvoice?->credit_card_id) == $card->id ? 'selected' : '' }}>
                        {{ $card->displayName() }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('credit_card_id')" class="mt-2" />
        </div>

        <!-- Parcelas (somente criação) -->
        @if(!$isEdit)
            <div x-show="paymentMethod === 'credit_card'" x-transition>
                <x-input-label for="installment_total" value="Parcelas (opcional)" class="dark:text-gray-300" />
                <x-text-input id="installment_total" name="installment_total" type="number" min="2" max="48"
                              class="mt-1 block w-full dark:bg-gray-900 dark:border-gray-700 dark:text-gray-100" placeholder="Ex: 3 (deixe vazio para à vista)" />
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Deixe vazio para pagamento à vista. Mínimo 2 parcelas.</p>
                <x-input-error :messages="$errors->get('installment_total')" class="mt-2" />
            </div>
        @endif

        <!-- Recorrente -->
        <div class="flex items-center gap-2">
            <input type="hidden" name="is_recurring" value="0">
            <input type="checkbox" id="is_recurring" name="is_recurring" value="1"
                   class="rounded border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-indigo-600 shadow-sm focus:ring-indigo-500"
                   {{ old('is_recurring', $transaction?->is_recurring) ? 'checked' : '' }} />
            <x-input-label for="is_recurring" value="Transação recorrente" class="dark:text-gray-300" />
        </div>

        <!-- Tags -->
        <div>
            <x-input-label for="tags" value="Tags (opcional)" class="dark:text-gray-300" />
            <x-text-input id="tags" name="tags" type="text" class="mt-1 block w-full dark:bg-gray-900 dark:border-gray-700 dark:text-gray-100"
                          :value="old('tags', $transaction?->tags ? implode(', ', $transaction->tags) : '')"
                          placeholder="Ex: casa, essencial, lazer (separadas por vírgula)" />
            <x-input-error :messages="$errors->get('tags')" class="mt-2" />
        </div>

        <!-- Notas -->
        <div>
            <x-input-label for="notes" value="Observações" class="dark:text-gray-300" />
            <textarea id="notes" name="notes" rows="2"
                      class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                      placeholder="Anotações opcionais...">{{ old('notes', $transaction?->notes) }}</textarea>
            <x-input-error :messages="$errors->get('notes')" class="mt-2" />
        </div>

        <!-- Ações -->
        <div class="flex flex-col sm:flex-row sm:items-center gap-4 pt-2">
            <x-primary-button class="w-full sm:w-auto justify-center">{{ $isEdit ? 'Salvar' : 'Registrar' }}</x-primary-button>
            <a href="{{ route('transactions.index') }}" class="w-full sm:w-auto text-center text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200">Cancelar</a>
        </div>
    </div>
</form>
