<div class="grid grid-cols-1 md:grid-cols-2 gap-6" x-data="{ type: '{{ old('type', $recurring?->type?->value ?? 'expense') }}' }">
    <!-- Tipo -->
    <div>
        <x-input-label for="type" value="Tipo" class="dark:text-gray-300" />
        <select id="type" name="type" x-model="type" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
            @foreach($types as $typeEnum)
                @if($typeEnum->value !== 'transfer' && $typeEnum->value !== 'credit_card_payment')
                    <option value="{{ $typeEnum->value }}">
                        {{ $typeEnum->label() }}
                    </option>
                @endif
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('type')" class="mt-2" />
    </div>

    <!-- Descrição -->
    <div>
        <x-input-label for="description" value="Descrição" class="dark:text-gray-300" />
        <x-text-input id="description" class="block mt-1 w-full dark:bg-gray-900 dark:border-gray-700 dark:text-gray-100" type="text" name="description" :value="old('description', $recurring?->description)" required autofocus placeholder="Ex: Netflix, Aluguel, Salário" />
        <x-input-error :messages="$errors->get('description')" class="mt-2" />
    </div>

    <!-- Valor -->
    <div>
        <x-input-label for="amount" value="Valor (R$)" class="dark:text-gray-300" />
        <x-text-input id="amount" class="block mt-1 w-full dark:bg-gray-900 dark:border-gray-700 dark:text-gray-100" type="number" step="0.01" min="0.01" name="amount" :value="old('amount', $recurring?->amount)" required />
        <x-input-error :messages="$errors->get('amount')" class="mt-2" />
    </div>

    <!-- Frequência -->
    <div>
        <x-input-label for="frequency" value="Frequência" class="dark:text-gray-300" />
        <select id="frequency" name="frequency" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
            <option value="daily" {{ old('frequency', $recurring?->frequency) == 'daily' ? 'selected' : '' }}>Diária</option>
            <option value="weekly" {{ old('frequency', $recurring?->frequency) == 'weekly' ? 'selected' : '' }}>Semanal</option>
            <option value="monthly" {{ old('frequency', $recurring?->frequency ?? 'monthly') == 'monthly' ? 'selected' : '' }}>Mensal</option>
            <option value="yearly" {{ old('frequency', $recurring?->frequency) == 'yearly' ? 'selected' : '' }}>Anual</option>
        </select>
        <x-input-error :messages="$errors->get('frequency')" class="mt-2" />
    </div>

    <!-- Data Inicial/Próxima -->
    <div>
        <x-input-label for="start_date" value="Começa em (Primeira ou Próxima Cobrança)" class="dark:text-gray-300" />
        <x-text-input id="start_date" class="block mt-1 w-full dark:bg-gray-900 dark:border-gray-700 dark:text-gray-100" type="date" name="start_date" :value="old('start_date', $recurring?->start_date ? $recurring->start_date->format('Y-m-d') : date('Y-m-d'))" required />
        <x-input-error :messages="$errors->get('start_date')" class="mt-2" />
    </div>
    
    <!-- Data Final -->
    <div>
        <x-input-label for="end_date" value="Termina em (Opcional)" class="dark:text-gray-300" />
        <x-text-input id="end_date" class="block mt-1 w-full dark:bg-gray-900 dark:border-gray-700 dark:text-gray-100" type="date" name="end_date" :value="old('end_date', $recurring?->end_date?->format('Y-m-d'))" />
        <x-input-error :messages="$errors->get('end_date')" class="mt-2" />
    </div>

    @if($recurring)
        <!-- Hidden input in case we are editing to preserve the true next_date that generated transactions offset -->
        <input type="hidden" name="next_date" value="{{ old('next_date', $recurring->next_date->format('Y-m-d')) }}">
    @endif

    <!-- Conta -->
    <div x-show="type !== 'income'">
        <x-input-label value="Meio de Pagamento" class="dark:text-gray-300" />
        <div class="mt-2 space-y-4">
            <!-- Conta Corrente -->
            <div>
                <label class="flex items-center mb-2">
                    <input type="radio" name="payment_method_type" value="account" class="text-indigo-600 focus:ring-indigo-500" 
                           {{ old('credit_card_id', $recurring?->credit_card_id) ? '' : 'checked' }}
                           x-data="{ checked: {{ old('credit_card_id', $recurring?->credit_card_id) ? 'false' : 'true' }} }"
                           x-on:change="$dispatch('payment-method-changed', 'account')">
                    <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Conta / Dinheiro</span>
                </label>
                <select id="account_id" name="account_id" :disabled="type === 'income'" class="block w-full text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                        x-data="{ show: {{ old('credit_card_id', $recurring?->credit_card_id) ? 'false' : 'true' }} }"
                        x-show="show" x-on:payment-method-changed.window="show = ($event.detail === 'account')">
                    <option value="">Selecione uma conta...</option>
                    @foreach($accounts as $account)
                        <option value="{{ $account->id }}" {{ old('account_id', $recurring?->account_id) == $account->id ? 'selected' : '' }}>
                            {{ $account->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Cartão de Crédito -->
            <div>
                <label class="flex items-center mb-2">
                    <input type="radio" name="payment_method_type" value="credit_card" class="text-indigo-600 focus:ring-indigo-500"
                           {{ old('credit_card_id', $recurring?->credit_card_id) ? 'checked' : '' }}
                           x-on:change="$dispatch('payment-method-changed', 'credit_card')">
                    <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Cartão de Crédito</span>
                </label>
                <select id="credit_card_id" name="credit_card_id" class="block w-full text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                        x-data="{ show: {{ old('credit_card_id', $recurring?->credit_card_id) ? 'true' : 'false' }} }"
                        x-show="show" x-on:payment-method-changed.window="show = ($event.detail === 'credit_card')">
                    <option value="">Selecione um cartão...</option>
                    @foreach($creditCards as $card)
                        <option value="{{ $card->id }}" {{ old('credit_card_id', $recurring?->credit_card_id) == $card->id ? 'selected' : '' }}>
                            {{ $card->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
        <x-input-error :messages="$errors->get('account_id')" class="mt-2" />
        <x-input-error :messages="$errors->get('credit_card_id')" class="mt-2" />
    </div>

    <!-- Conta de Recebimento (Apenas para Receitas) -->
    <div x-show="type === 'income'" style="display: none;">
        <x-input-label for="income_account_id" value="Conta de Recebimento" class="dark:text-gray-300" />
        <select id="income_account_id" name="account_id" :disabled="type !== 'income'" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
            <option value="">Selecione a conta...</option>
            @foreach($accounts as $account)
                <option value="{{ $account->id }}" {{ old('account_id', $recurring?->account_id) == $account->id ? 'selected' : '' }}>
                    {{ $account->name }}
                </option>
            @endforeach
        </select>
    </div>

    <!-- Categoria -->
    <div>
        <x-input-label for="category_id" value="Categoria" class="dark:text-gray-300" />
        <select id="category_id" name="category_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
            <option value="">Sem categoria</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" {{ old('category_id', $recurring?->category_id) == $category->id ? 'selected' : '' }}>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
    </div>

    <!-- Ativo -->
    <div class="col-span-1 md:col-span-2 flex items-center mt-2">
        <input id="is_active" type="checkbox" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" name="is_active" value="1" {{ old('is_active', $recurring?->is_active ?? true) ? 'checked' : '' }}>
        <label for="is_active" class="ml-2 block text-sm text-gray-900 dark:text-gray-300">
            Regra Ativa (Gerar transações automaticamente)
        </label>
    </div>

    <!-- Notas -->
    <div class="col-span-1 md:col-span-2">
        <x-input-label for="notes" value="Observações (opcional)" class="dark:text-gray-300" />
        <textarea id="notes" name="notes" rows="3" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('notes', $recurring?->notes) }}</textarea>
        <x-input-error :messages="$errors->get('notes')" class="mt-2" />
    </div>

    <!-- Tags -->
    <div class="col-span-1 md:col-span-2" x-data="{
        newTag: '',
        tags: {{ json_encode(old('tags') ? (is_string(old('tags')) ? array_map('trim', explode(',', old('tags'))) : old('tags')) : ($recurring?->tags ?? [])) }},
        addTag() {
            const t = this.newTag.trim().toLowerCase().replace(/[^a-z0-9_.-]/g, '');
            if (t && !this.tags.includes(t)) {
                this.tags.push(t);
            }
            this.newTag = '';
        },
        removeTag(index) {
            this.tags.splice(index, 1);
        }
    }" @click.away="addTag">
        <x-input-label for="tags_input" value="Tags (opcional)" class="dark:text-gray-300" />
        <div class="mt-1 flex flex-wrap gap-2 p-2 bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-700 rounded-md shadow-sm focus-within:ring-1 focus-within:ring-indigo-500 focus-within:border-indigo-500 cursor-text"
             @click="$refs.tagInput.focus()">
            <template x-for="(tag, index) in tags" :key="index">
                <span class="inline-flex items-center px-2 py-1 rounded bg-indigo-100 dark:bg-indigo-900 text-indigo-800 dark:text-indigo-200 text-xs font-medium">
                    <span x-text="'#' + tag"></span>
                    <button type="button" @click.stop="removeTag(index)" class="ml-1.5 text-indigo-500 hover:text-indigo-700 dark:hover:text-indigo-300 focus:outline-none font-bold">
                        &times;
                    </button>
                </span>
            </template>
            <input id="tags_input" x-ref="tagInput" type="text" x-model="newTag" 
                   @keydown.enter.prevent="addTag" 
                   @keydown.comma.prevent="addTag" 
                   @keydown.space.prevent="addTag" 
                   @keydown.backspace="if(newTag === '' && tags.length > 0) removeTag(tags.length - 1)"
                   class="flex-1 outline-none min-w-[150px] bg-transparent text-sm border-none p-0 focus:ring-0 dark:text-gray-100"
                   placeholder="Adicionar tag..." />
        </div>
        <input type="hidden" name="tags" :value="tags.join(',')" />
        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Separe as tags com espaço ou vírgula.</p>
        <x-input-error :messages="$errors->get('tags')" class="mt-2" />
    </div>
</div>
