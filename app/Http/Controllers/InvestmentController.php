<?php

namespace App\Http\Controllers;

use App\Enums\InvestmentType;
use App\Models\Investment;
use App\Models\InvestmentSnapshot;
use App\Services\XlsxReader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\View\View;

class InvestmentController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $query = $user->investments()->withCount('movements');

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('category')) {
            $typesInCategory = collect(InvestmentType::cases())
                ->filter(fn ($t) => $t->category() === $request->category)
                ->pluck('value');
            $query->whereIn('type', $typesInCategory);
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        $investments = $query->orderByDesc('current_amount')->get();

        // KPIs
        $totalInvested = $investments->sum('invested_amount');
        $totalCurrent = $investments->sum('current_amount');
        $totalProfit = $totalCurrent - $totalInvested;
        $profitPercentage = $totalInvested > 0 ? ($totalProfit / $totalInvested) * 100 : 0;

        // Net amounts (after IOF/IR)
        $totalNet = $investments->sum(fn ($inv) => $inv->netAmount());

        // Group by category for summary
        $byCategory = $investments->groupBy(fn ($inv) => $inv->type->category())->map(function ($group) {
            return [
                'total_invested' => $group->sum('invested_amount'),
                'total_current' => $group->sum('current_amount'),
                'total_net' => $group->sum(fn ($inv) => $inv->netAmount()),
                'count' => $group->count(),
            ];
        });

        $types = InvestmentType::cases();
        $categories = collect(InvestmentType::cases())->map(fn ($t) => $t->category())->unique()->values();

        // ── Chart Data ─────────────────────────────────────────────

        $now = now();
        $monthNames = ['Jan','Fev','Mar','Abr','Mai','Jun','Jul','Ago','Set','Out','Nov','Dez'];

        // Composition Doughnut
        $investmentsByCategory = $investments
            ->groupBy(fn ($inv) => $inv->type->category())
            ->map(fn ($group) => round($group->sum(fn ($inv) => $inv->netAmount()), 2))
            ->sortByDesc(fn ($v) => $v);

        $invChartLabels = $investmentsByCategory->keys()->values()->toArray();
        $invChartValues = $investmentsByCategory->values()->toArray();
        $invChartColors = ['#6366f1', '#22c55e', '#f59e0b', '#ef4444', '#06b6d4', '#a855f7', '#ec4899', '#64748b'];

        // Portfolio Evolution (12 months) - highly accurate historical net value
        $investmentIds = $investments->pluck('id');
        $portfolioLabels = [];
        $portfolioEvolution = [];

        for ($i = 11; $i >= 0; $i--) {
            // Evaluated at the end of the historical month
            $date = $now->copy()->subMonths($i)->endOfMonth();
            if ($i === 0) {
                $date = $now; // For current month, use exactly now
            }
            
            $portfolioLabels[] = $monthNames[$date->month - 1] . '/' . $date->format('y');

            $monthNetValue = 0;
            foreach ($investments as $inv) {
                $monthNetValue += $inv->netAmountAt($date);
            }
            $portfolioEvolution[] = round($monthNetValue, 2);
        }

        // Monthly Yields (6 months) — sum of rendimento movements per month (Gross Yields)
        $grossYieldLabels = [];
        $grossYieldData = [];

        $yieldMovements = \App\Models\InvestmentMovement::whereIn('investment_id', $investmentIds)
            ->whereIn('type', ['rendimento', 'dividendo', 'jcp', 'amortizacao'])
            ->where('date', '>=', $now->copy()->subMonths(5)->startOfMonth())
            ->orderBy('date')
            ->get()
            ->groupBy(fn($m) => $m->date->format('Y-m'));

        for ($i = 5; $i >= 0; $i--) {
            $date = $now->copy()->subMonths($i);
            $key = $date->format('Y-m');
            $grossYieldLabels[] = $monthNames[$date->month - 1] . '/' . $date->format('y');
            $grossYieldData[] = isset($yieldMovements[$key]) ? round($yieldMovements[$key]->sum('amount'), 2) : 0;
        }

        // Weighted average annual yield rate
        $weightedYieldSum = 0;
        $weightedBase = 0;
        foreach ($investments as $inv) {
            if ($inv->annual_yield_rate && $inv->current_amount > 0) {
                $weightedYieldSum += (float) $inv->annual_yield_rate * (float) $inv->current_amount;
                $weightedBase += (float) $inv->current_amount;
            }
        }
        $avgAnnualRate = $weightedBase > 0 ? $weightedYieldSum / $weightedBase : 10.0;

        // Projections (12 months)
        $projectionLabels = ['Hoje'];
        $projConservative = [(float) $totalNet];
        $projRealistic = [(float) $totalNet];
        $projOptimistic = [(float) $totalNet];

        $monthlyRateConservative = pow(1 + ($avgAnnualRate * 0.8 / 100), 1/12) - 1;
        $monthlyRateRealistic = pow(1 + ($avgAnnualRate / 100), 1/12) - 1;
        $monthlyRateOptimistic = pow(1 + ($avgAnnualRate * 1.2 / 100), 1/12) - 1;

        for ($i = 1; $i <= 12; $i++) {
            $futureDate = $now->copy()->addMonths($i);
            $projectionLabels[] = $monthNames[$futureDate->month - 1] . '/' . $futureDate->format('y');
            $projConservative[] = round($projConservative[0] * pow(1 + $monthlyRateConservative, $i), 2);
            $projRealistic[] = round($projRealistic[0] * pow(1 + $monthlyRateRealistic, $i), 2);
            $projOptimistic[] = round($projOptimistic[0] * pow(1 + $monthlyRateOptimistic, $i), 2);
        }

        // Monthly net growth for KPI (pure net liquid yield generated by movements in that specific month)
        $currentMonthGrowth = 0;
        $prevMonthGrowth = 0;

        $startOfCurrentMonth = $now->copy()->startOfMonth();
        $startOfPrevMonth = $now->copy()->subMonth()->startOfMonth();
        $endOfPrevMonth = $now->copy()->subMonth()->endOfMonth();

        foreach ($investments as $inv) {
            // Sum all net yield movements for the current month
            $currentMonthGrowth += $inv->movements()
                ->whereIn('type', ['rendimento', 'dividendo', 'jcp', 'amortizacao'])
                ->where('date', '>=', $startOfCurrentMonth)
                ->where('date', '<=', $now)
                ->get()
                ->sum(fn($m) => $m->netAmount());

            // Sum all net yield movements for the previous month
            $prevMonthGrowth += $inv->movements()
                ->whereIn('type', ['rendimento', 'dividendo', 'jcp', 'amortizacao'])
                ->where('date', '>=', $startOfPrevMonth)
                ->where('date', '<=', $endOfPrevMonth)
                ->get()
                ->sum(fn($m) => $m->netAmount());
        }

        $monthlyGrowth = round($currentMonthGrowth, 2);
        $prevMonthGrowth = round($prevMonthGrowth, 2);

        // Top 5 Performers
        $topPerformers = $investments
            ->filter(fn($inv) => $inv->invested_amount > 0)
            ->sortByDesc(fn($inv) => $inv->invested_amount > 0 ? (($inv->netAmount() - $inv->invested_amount) / $inv->invested_amount) * 100 : 0)
            ->take(5)
            ->values();

        return view('investments.index', compact(
            'investments', 'totalInvested', 'totalCurrent', 'totalProfit',
            'profitPercentage', 'totalNet', 'byCategory', 'types', 'categories',
            'invChartLabels', 'invChartValues', 'invChartColors',
            'portfolioLabels', 'portfolioEvolution',
            'grossYieldLabels', 'grossYieldData',
            'projectionLabels', 'projConservative', 'projRealistic', 'projOptimistic',
            'topPerformers', 'avgAnnualRate',
            'monthlyGrowth', 'prevMonthGrowth',
        ));
    }

    public function create(Request $request): View
    {
        return view('investments.create', [
            'types' => InvestmentType::cases(),
            'accounts' => $request->user()->accounts()->active()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string',
            'institution' => 'nullable|string|max:255',
            'ticker' => 'nullable|string|max:20',
            'invested_amount' => 'required|numeric|min:0.01',
            'current_amount' => 'nullable|numeric|min:0',
            'annual_yield_rate' => 'nullable|numeric|min:0|max:100',
            'yield_index' => 'nullable|string|in:CDI,SELIC,IPCA,PREFIXADO',
            'yield_rate' => 'nullable|numeric|min:0|max:999',
            'start_date' => 'nullable|date',
            'maturity_date' => 'nullable|date',
            'snapshot_day' => 'nullable|integer|min:1|max:28',
            'is_active' => 'boolean',
            'notes' => 'nullable|string',
            'account_id' => 'required|exists:accounts,id',
        ]);

        $accountId = $validated['account_id'];
        unset($validated['account_id']);

        $validated['user_id'] = $request->user()->id;
        $validated['current_amount'] = $validated['current_amount'] ?? $validated['invested_amount'];
        $validated['is_active'] = $request->boolean('is_active');

        // For Tesouro Selic: clear auto-yield fields
        if ($validated['type'] === InvestmentType::TESOURO_SELIC->value) {
            $validated['yield_index'] = null;
            $validated['yield_rate'] = null;
            $validated['annual_yield_rate'] = null;
        }

        $investment = Investment::create($validated);

        // Auto-create initial APORTE movement for cash flow
        if ($investment->invested_amount > 0) {
            $movementDate = $investment->start_date ?? now();

            $investment->movements()->create([
                'type' => \App\Enums\InvestmentMovementType::APORTE->value,
                'amount' => $investment->invested_amount,
                'date' => $movementDate,
                'notes' => 'Aporte inicial automático',
            ]);

            // Debit the bank account
            $category = $request->user()->categories()->where('name', 'Aporte de Investimento')->first();

            $request->user()->transactions()->create([
                'account_id' => $accountId,
                'category_id' => $category?->id,
                'type' => \App\Enums\TransactionType::EXPENSE,
                'description' => 'Aporte Inicial - ' . $investment->name,
                'amount' => $investment->invested_amount,
                'date' => $movementDate->toDateString(),
                'notes' => 'Débito referente à criação do investimento',
                'is_recurring' => false,
            ]);
        }

        return redirect()->route('investments.index')
            ->with('success', 'Investimento criado e saldo debitado com sucesso!');
    }

    public function show(Request $request, Investment $investment): View
    {
        $this->authorize('view', $investment);

        $investment->load(['movements' => fn ($q) => $q->orderByDesc('date')->orderByDesc('id')]);

        // Load snapshots for Tesouro Selic
        $snapshots = $investment->isTesouroSelic()
            ? $investment->snapshots()->orderByDesc('year')->orderByDesc('month')->get()
            : collect();

        $movementTypes = \App\Enums\InvestmentMovementType::cases();
        $accounts = $request->user()->accounts()->active()->orderBy('name')->get();

        return view('investments.show', compact('investment', 'movementTypes', 'accounts', 'snapshots'));
    }

    public function edit(Investment $investment): View
    {
        $this->authorize('update', $investment);

        return view('investments.edit', [
            'investment' => $investment,
            'types' => InvestmentType::cases(),
        ]);
    }

    public function update(Request $request, Investment $investment): RedirectResponse
    {
        $this->authorize('update', $investment);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string',
            'institution' => 'nullable|string|max:255',
            'ticker' => 'nullable|string|max:20',
            'invested_amount' => 'sometimes|numeric|min:0',
            'current_amount' => 'nullable|numeric|min:0',
            'annual_yield_rate' => 'nullable|numeric|min:0|max:100',
            'yield_index' => 'nullable|string|in:CDI,SELIC,IPCA,PREFIXADO',
            'yield_rate' => 'nullable|numeric|min:0|max:999',
            'start_date' => 'nullable|date',
            'maturity_date' => 'nullable|date',
            'snapshot_day' => 'nullable|integer|min:1|max:28',
            'is_active' => 'boolean',
            'notes' => 'nullable|string',
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        $investment->update($validated);

        return redirect()->route('investments.index')
            ->with('success', 'Investimento atualizado!');
    }

    public function destroy(Investment $investment): RedirectResponse
    {
        $this->authorize('delete', $investment);

        $investment->delete();

        return redirect()->route('investments.index')
            ->with('success', 'Investimento excluído!');
    }

    public function updateYields(): RedirectResponse
    {
        Artisan::call('investments:update-yields');

        return redirect()->route('investments.index')
            ->with('success', 'Rendimentos atualizados com sucesso!');
    }

    /**
     * Import a snapshot from an XLSX spreadsheet (XP Extrato Consolidado format).
     */
    public function importSnapshot(Request $request, Investment $investment): RedirectResponse
    {
        $this->authorize('update', $investment);

        $request->validate([
            'spreadsheet' => 'required|file|mimes:xlsx|max:5120',
            'snapshot_year' => 'required|integer|min:2020|max:2099',
            'snapshot_month' => 'required|integer|min:1|max:12',
        ]);

        $file = $request->file('spreadsheet');
        $rows = XlsxReader::read($file->getPathname());

        // Find the row matching this investment name
        $investmentName = strtolower(trim($investment->name));
        $found = false;

        foreach ($rows as $row) {
            if (empty($row[0]) || !is_string($row[0])) continue;

            $rowName = strtolower(trim($row[0]));

            // Match by investment name (fuzzy: contains)
            if (str_contains($rowName, $investmentName) || str_contains($investmentName, $rowName)) {
                // Columns: A=Título, B=Vencimento, C=Investido, D=Bruto, E=Líquido, F=Qty
                $invested = is_numeric($row[2] ?? null) ? (float) $row[2] : 0;
                $gross = is_numeric($row[3] ?? null) ? (float) $row[3] : 0;
                $net = is_numeric($row[4] ?? null) ? (float) $row[4] : 0;
                $qty = is_numeric($row[5] ?? null) ? (float) $row[5] : null;

                if ($invested <= 0 && $gross <= 0) continue;

                InvestmentSnapshot::updateOrCreate(
                    [
                        'investment_id' => $investment->id,
                        'year' => $request->snapshot_year,
                        'month' => $request->snapshot_month,
                    ],
                    [
                        'invested_amount' => $invested,
                        'gross_amount' => $gross,
                        'net_amount' => $net,
                        'quantity' => $qty,
                    ],
                );

                // Sync the investment's current values from this snapshot
                $investment->update([
                    'invested_amount' => $invested,
                    'current_amount' => $net,
                ]);

                // Sync initial aporte movement to reflect real invested amount
                $existingAporte = \App\Models\InvestmentMovement::where('investment_id', $investment->id)
                    ->where('type', 'aporte')
                    ->orderBy('date')
                    ->first();

                if ($existingAporte) {
                    $existingAporte->update(['amount' => round($invested, 2)]);
                } else {
                    \App\Models\InvestmentMovement::create([
                        'investment_id' => $investment->id,
                        'type' => 'aporte',
                        'amount' => round($invested, 2),
                        'date' => $investment->start_date ?? now(),
                        'notes' => 'Aporte inicial (importado via planilha)',
                    ]);
                }

                // Create rendimento movement for this month's yield
                $prevSnapshot = InvestmentSnapshot::where('investment_id', $investment->id)
                    ->where(function ($q) use ($request) {
                        $q->where('year', '<', $request->snapshot_year)
                          ->orWhere(function ($q2) use ($request) {
                              $q2->where('year', $request->snapshot_year)
                                 ->where('month', '<', $request->snapshot_month);
                          });
                    })
                    ->orderByDesc('year')->orderByDesc('month')
                    ->first();

                if ($prevSnapshot) {
                    // Monthly yield = net growth minus new deposits
                    $netGrowth = $net - (float) $prevSnapshot->net_amount;
                    $newDeposits = $invested - (float) $prevSnapshot->invested_amount;
                    $monthYield = $netGrowth - max(0, $newDeposits);
                } else {
                    // First snapshot: yield is net - invested
                    $monthYield = $net - $invested;
                }

                if ($monthYield > 0.005) {
                    $snapshotDate = \Carbon\Carbon::create($request->snapshot_year, $request->snapshot_month, 1)->endOfMonth();
                    \App\Models\InvestmentMovement::updateOrCreate(
                        [
                            'investment_id' => $investment->id,
                            'type' => 'rendimento',
                            'date' => $snapshotDate->toDateString(),
                        ],
                        [
                            'amount' => round($monthYield, 2),
                            'notes' => "Rendimento Tesouro Selic ({$request->snapshot_month}/{$request->snapshot_year})",
                        ],
                    );
                }

                $found = true;
                break;
            }
        }

        if (!$found) {
            return redirect()->route('investments.show', $investment)
                ->with('error', "Não encontrei \"{$investment->name}\" na planilha. Verifique se o nome do investimento corresponde ao título na planilha.");
        }

        return redirect()->route('investments.show', $investment)
            ->with('success', "Snapshot de {$request->snapshot_month}/{$request->snapshot_year} importado com sucesso!");
    }

    /**
     * Bulk import snapshots from an XP Extrato Consolidado spreadsheet.
     * Auto-detects period and matches investments by name.
     */
    public function importBulkSnapshot(Request $request): RedirectResponse
    {
        $request->validate([
            'spreadsheet' => 'required|file|mimes:xlsx|max:5120',
        ]);

        $file = $request->file('spreadsheet');
        $rows = XlsxReader::read($file->getPathname());

        if (count($rows) < 5) {
            return redirect()->route('investments.index')
                ->with('error', 'Planilha inválida: formato não reconhecido.');
        }

        // Extract period from header row: "EXTRATO CONSOLIDADO - MM/YYYY"
        $headerText = $rows[0][0] ?? '';
        if (preg_match('/(\d{2})\/(\d{4})/', $headerText, $matches)) {
            $month = (int) $matches[1];
            $year = (int) $matches[2];
        } else {
            return redirect()->route('investments.index')
                ->with('error', 'Não foi possível identificar o período na planilha.');
        }

        // Get all Tesouro Selic investments for this user
        $investments = $request->user()->investments()
            ->where('type', 'tesouro_selic')
            ->active()
            ->get();

        if ($investments->isEmpty()) {
            return redirect()->route('investments.index')
                ->with('error', 'Nenhum investimento do tipo Tesouro Selic cadastrado.');
        }

        $matched = 0;
        $details = [];

        // Process data rows (skip header rows 0-3 and the Total/footer rows)
        foreach ($rows as $i => $row) {
            if ($i < 4) continue; // Skip header rows

            $rowName = is_string($row[0] ?? null) ? strtolower(trim($row[0])) : '';
            if (empty($rowName) || $rowName === 'total') continue;

            // Try to match with an investment
            foreach ($investments as $investment) {
                $invName = strtolower(trim($investment->name));

                if (!str_contains($rowName, $invName) && !str_contains($invName, $rowName)) {
                    continue;
                }

                // Columns: A=Título, B=Vencimento, C=Investido, D=Bruto, E=Líquido, F=Qty
                $invested = is_numeric($row[2] ?? null) ? (float) $row[2] : 0;
                $gross = is_numeric($row[3] ?? null) ? (float) $row[3] : 0;
                $net = is_numeric($row[4] ?? null) ? (float) $row[4] : 0;
                $qty = is_numeric($row[5] ?? null) ? (float) $row[5] : null;

                if ($invested <= 0 && $gross <= 0) continue;

                // Create/update snapshot
                InvestmentSnapshot::updateOrCreate(
                    [
                        'investment_id' => $investment->id,
                        'year' => $year,
                        'month' => $month,
                    ],
                    [
                        'invested_amount' => $invested,
                        'gross_amount' => $gross,
                        'net_amount' => $net,
                        'quantity' => $qty,
                    ],
                );

                // Sync investment values
                $investment->update([
                    'invested_amount' => $invested,
                    'current_amount' => $net,
                ]);

                // Sync aporte movement
                $existingAporte = \App\Models\InvestmentMovement::where('investment_id', $investment->id)
                    ->where('type', 'aporte')
                    ->orderBy('date')
                    ->first();

                if ($existingAporte) {
                    $existingAporte->update(['amount' => round($invested, 2)]);
                } else {
                    \App\Models\InvestmentMovement::create([
                        'investment_id' => $investment->id,
                        'type' => 'aporte',
                        'amount' => round($invested, 2),
                        'date' => $investment->start_date ?? now(),
                        'notes' => 'Aporte inicial (importado via planilha)',
                    ]);
                }

                // Calculate and register rendimento
                $prevSnapshot = InvestmentSnapshot::where('investment_id', $investment->id)
                    ->where(function ($q) use ($year, $month) {
                        $q->where('year', '<', $year)
                          ->orWhere(function ($q2) use ($year, $month) {
                              $q2->where('year', $year)->where('month', '<', $month);
                          });
                    })
                    ->orderByDesc('year')->orderByDesc('month')
                    ->first();

                if ($prevSnapshot) {
                    $netGrowth = $net - (float) $prevSnapshot->net_amount;
                    $newDeposits = $invested - (float) $prevSnapshot->invested_amount;
                    $monthYield = $netGrowth - max(0, $newDeposits);
                } else {
                    $monthYield = $net - $invested;
                }

                if ($monthYield > 0.005) {
                    $snapshotDate = \Carbon\Carbon::create($year, $month, 1)->endOfMonth();
                    \App\Models\InvestmentMovement::updateOrCreate(
                        [
                            'investment_id' => $investment->id,
                            'type' => 'rendimento',
                            'date' => $snapshotDate->toDateString(),
                        ],
                        [
                            'amount' => round($monthYield, 2),
                            'notes' => "Rendimento Tesouro Selic ({$month}/{$year})",
                        ],
                    );
                }

                $matched++;
                $details[] = "{$investment->name}: R$ " . number_format($net, 2, ',', '.');
                break; // Move to next row
            }
        }

        if ($matched === 0) {
            return redirect()->route('investments.index')
                ->with('error', 'Nenhum investimento correspondente encontrado na planilha.');
        }

        $detailStr = implode(', ', $details);
        return redirect()->route('investments.index')
            ->with('success', "Importação {$month}/{$year}: {$matched} investimento(s) atualizado(s) — {$detailStr}");
    }
}
