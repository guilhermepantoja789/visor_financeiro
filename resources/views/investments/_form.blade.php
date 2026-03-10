@php
    $isEdit = !is_null($investment);
@endphp

<form method="POST" action="{{ $isEdit ? route('investments.update', $investment) : route('investments.store') }}">
    @csrf
    @if($isEdit) @method('PUT') @endif

    <div class="space-y-6">
        <!-- Nome -->
        <div>
            <x-input-label for="name" value="Nome" class="dark:text-gray-300" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                          :value="old('name', $investment?->name)" required placeholder="Ex: Tesouro Selic 2029, PETR4" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Tipo -->
        <div>
            <x-input-label for="type" value="Tipo" class="dark:text-gray-300" />
            <select id="type" name="type"
                    class="mt-1 block w-full border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                @foreach($types as $type)
                    <option value="{{ $type->value }}" {{ old('type', $investment?->type?->value) === $type->value ? 'selected' : '' }}>
                        {{ $type->label() }} ({{ $type->category() }})
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('type')" class="mt-2" />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <!-- Instituição -->
            <div>
                <x-input-label for="institution" value="Instituição" class="dark:text-gray-300" />
                <x-text-input id="institution" name="institution" type="text" class="mt-1 block w-full dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                              :value="old('institution', $investment?->institution)" placeholder="Ex: XP, Nubank, B3" />
                <x-input-error :messages="$errors->get('institution')" class="mt-2" />
            </div>

            <!-- Ticker -->
            <div>
                <x-input-label for="ticker" value="Ticker (opcional)" class="dark:text-gray-300" />
                <x-text-input id="ticker" name="ticker" type="text" class="mt-1 block w-full dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                              :value="old('ticker', $investment?->ticker)" placeholder="Ex: PETR4, HGLG11" />
                <x-input-error :messages="$errors->get('ticker')" class="mt-2" />
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-{{ $isEdit ? '2' : '3' }} gap-4">
            <!-- Valor Investido -->
            <div>
                <x-input-label for="invested_amount" value="Valor Inicial (R$)" class="dark:text-gray-300" />
                <input id="invested_amount" name="invested_amount" type="number" step="0.01"
                       class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm"
                       value="{{ old('invested_amount', $investment?->invested_amount) }}" placeholder="Ex: 1000.00" {{ $isEdit ? 'readonly' : 'required' }} />
                @if($isEdit)
                    <p class="text-xs text-gray-500 mt-1">Acrescente aportes pela aba do investimento.</p>
                @endif
                <x-input-error :messages="$errors->get('invested_amount')" class="mt-2" />
            </div>

            @if(!$isEdit)
            <!-- Conta Origem -->
            <div>
                <x-input-label for="account_id" value="Origem do Dinheiro" class="dark:text-gray-300" />
                <select id="account_id" name="account_id"
                        class="mt-1 block w-full border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" required>
                    <option value="">Selecione a conta...</option>
                    @foreach($accounts as $account)
                        <option value="{{ $account->id }}" {{ old('account_id') == $account->id ? 'selected' : '' }}>
                            {{ $account->name }} (R$ {{ number_format($account->balance(), 2, ',', '.') }})
                        </option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('account_id')" class="mt-2" />
            </div>
            @endif

            <!-- Valor Atual -->
            <div>
                <x-input-label for="current_amount" value="Valor Atual (R$)" class="dark:text-gray-300" />
                <x-text-input id="current_amount" name="current_amount" type="number" step="0.01" class="mt-1 block w-full dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                              :value="old('current_amount', $investment?->current_amount)" placeholder="Deixe vazio = mesmo do investido" />
                <x-input-error :messages="$errors->get('current_amount')" class="mt-2" />
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <!-- Data de Aplicação -->
            <div>
                <x-input-label for="start_date" value="Data de Aplicação" class="dark:text-gray-300" />
                <x-text-input id="start_date_main" name="start_date" type="date" class="mt-1 block w-full dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                              :value="old('start_date', $investment?->start_date?->format('Y-m-d'))" required />
                <x-input-error :messages="$errors->get('start_date')" class="mt-2" />
            </div>

            <!-- Taxa de rentabilidade anual -->
            <div>
                <x-input-label for="annual_yield_rate" value="Rentabilidade Anual (%)" class="dark:text-gray-300" />
                <x-text-input id="annual_yield_rate" name="annual_yield_rate" type="number" step="0.01" class="mt-1 block w-full dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                              :value="old('annual_yield_rate', $investment?->annual_yield_rate)" placeholder="Ex: 12.5" />
                <x-input-error :messages="$errors->get('annual_yield_rate')" class="mt-2" />
            </div>

            <!-- Data de vencimento -->
            <div>
                <x-input-label for="maturity_date" value="Vencimento (opcional)" class="dark:text-gray-300" />
                <x-text-input id="maturity_date" name="maturity_date" type="date" class="mt-1 block w-full dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                              :value="old('maturity_date', $investment?->maturity_date?->format('Y-m-d'))" />
                <x-input-error :messages="$errors->get('maturity_date')" class="mt-2" />
            </div>
        </div>

        <!-- Rendimento Automático -->
        <div id="auto-yield-section" class="border border-indigo-200 dark:border-indigo-700 rounded-lg p-4 bg-indigo-50/50 dark:bg-indigo-900/20">
            <h4 class="text-sm font-semibold text-indigo-700 dark:text-indigo-300 mb-3">📈 Rendimento Automático</h4>
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-3">Configure para calcular rendimentos diários automaticamente (ideal para CDB, LCI, LCA, Tesouro).</p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Índice -->
                <div>
                    <x-input-label for="yield_index" value="Índice" class="dark:text-gray-300" />
                    <select id="yield_index" name="yield_index"
                            class="mt-1 block w-full border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                        <option value="">— Sem rendimento auto —</option>
                        <option value="CDI" {{ old('yield_index', $investment?->yield_index) === 'CDI' ? 'selected' : '' }}>CDI</option>
                        <option value="SELIC" {{ old('yield_index', $investment?->yield_index) === 'SELIC' ? 'selected' : '' }}>SELIC</option>
                        <option value="IPCA" {{ old('yield_index', $investment?->yield_index) === 'IPCA' ? 'selected' : '' }}>IPCA+</option>
                        <option value="PREFIXADO" {{ old('yield_index', $investment?->yield_index) === 'PREFIXADO' ? 'selected' : '' }}>Prefixado</option>
                    </select>
                    <x-input-error :messages="$errors->get('yield_index')" class="mt-2" />
                </div>

                <!-- % do índice -->
                <div>
                    <x-input-label for="yield_rate" value="% do Índice" class="dark:text-gray-300" />
                    <x-text-input id="yield_rate" name="yield_rate" type="number" step="0.01" class="mt-1 block w-full dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                  :value="old('yield_rate', $investment?->yield_rate)" placeholder="Ex: 110" />
                    <p class="text-xs text-gray-400 mt-1">Ex: 110 = 110% do CDI</p>
                    <x-input-error :messages="$errors->get('yield_rate')" class="mt-2" />
                </div>
            </div>
        </div>

        <!-- Tesouro Selic: Snapshot Day -->
        <div id="snapshot-section" class="border border-amber-200 dark:border-amber-700 rounded-lg p-4 bg-amber-50/50 dark:bg-amber-900/20" style="display: none;">
            <h4 class="text-sm font-semibold text-amber-700 dark:text-amber-300 mb-3">📊 Import de Planilha Mensal</h4>
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-3">O Tesouro Selic não calcula rendimento automaticamente. Faça upload da planilha de extrato mensal na página do investimento.</p>

            <div>
                <x-input-label for="snapshot_day" value="Dia do lembrete mensal" class="dark:text-gray-300" />
                <x-text-input id="snapshot_day" name="snapshot_day" type="number" min="1" max="28" class="mt-1 block w-full dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                              :value="old('snapshot_day', $investment?->snapshot_day ?? 5)" placeholder="Ex: 5" />
                <p class="text-xs text-gray-400 mt-1">Dia do mês em que o sistema lembrará de importar a planilha</p>
                <x-input-error :messages="$errors->get('snapshot_day')" class="mt-2" />
            </div>
        </div>

        <!-- Ativo -->
        <div class="flex items-center gap-2">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" id="is_active" name="is_active" value="1"
                   class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 shadow-sm focus:ring-indigo-500"
                   {{ old('is_active', $investment?->is_active ?? true) ? 'checked' : '' }} />
            <x-input-label for="is_active" value="Investimento ativo" class="dark:text-gray-300" />
        </div>

        <!-- Notas -->
        <div>
            <x-input-label for="notes" value="Observações" class="dark:text-gray-300" />
            <textarea id="notes" name="notes" rows="3"
                      class="mt-1 block w-full border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                      placeholder="Anotações opcionais...">{{ old('notes', $investment?->notes) }}</textarea>
            <x-input-error :messages="$errors->get('notes')" class="mt-2" />
        </div>

        <!-- Ações -->
        <div class="flex flex-col sm:flex-row sm:items-center gap-4 pt-2">
            <x-primary-button class="w-full sm:w-auto justify-center">{{ $isEdit ? 'Salvar' : 'Criar Investimento' }}</x-primary-button>
            <a href="{{ route('investments.index') }}" class="w-full sm:w-auto text-center text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200">Cancelar</a>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const typeSelect = document.getElementById('type');
    const autoYieldSection = document.getElementById('auto-yield-section');
    const snapshotSection = document.getElementById('snapshot-section');

    function toggleSections() {
        const isTesouroSelic = typeSelect.value === 'tesouro_selic';
        autoYieldSection.style.display = isTesouroSelic ? 'none' : 'block';
        snapshotSection.style.display = isTesouroSelic ? 'block' : 'none';
    }

    typeSelect.addEventListener('change', toggleSections);
    toggleSections(); // Run on page load
});
</script>
