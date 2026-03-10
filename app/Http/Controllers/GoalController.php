<?php

namespace App\Http\Controllers;

use App\Models\Goal;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Redirect;

class GoalController extends Controller
{
    public function index(Request $request): View
    {
        $goals = $request->user()->goals()
            ->orderBy('target_date')
            ->orderBy('name')
            ->get();

        return view('goals.index', compact('goals'));
    }

    public function create(): View
    {
        return view('goals.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'target_amount' => ['required', 'numeric', 'min:0.01'],
            'current_amount' => ['nullable', 'numeric', 'min:0'],
            'target_date' => ['nullable', 'date'],
            'color' => ['nullable', 'string', 'max:7'],
            'icon' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
        ]);

        $validated['current_amount'] = $validated['current_amount'] ?? 0;

        $request->user()->goals()->create($validated);

        return Redirect::route('goals.index')->with('success', 'Meta Financeira criada com sucesso!');
    }

    public function show(Request $request, string $id): View
    {
        $goal = $request->user()->goals()->findOrFail($id);
        
        return view('goals.show', compact('goal'));
    }

    public function edit(Request $request, string $id): View
    {
        $goal = $request->user()->goals()->findOrFail($id);
        
        return view('goals.edit', compact('goal'));
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $goal = $request->user()->goals()->findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'target_amount' => ['required', 'numeric', 'min:0.01'],
            'target_date' => ['nullable', 'date'],
            'color' => ['nullable', 'string', 'max:7'],
            'icon' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
        ]);

        $goal->update($validated);

        return Redirect::route('goals.index')->with('success', 'Meta atualizada com sucesso!');
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        $goal = $request->user()->goals()->findOrFail($id);
        $goal->delete();

        return Redirect::route('goals.index')->with('success', 'Meta excluída com sucesso!');
    }

    public function deposit(Request $request, string $id): RedirectResponse
    {
        $goal = $request->user()->goals()->findOrFail($id);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
        ]);

        $goal->increment('current_amount', $validated['amount']);

        return redirect()->back()->with('success', 'Saldo adicionado à meta!');
    }

    public function withdraw(Request $request, string $id): RedirectResponse
    {
        $goal = $request->user()->goals()->findOrFail($id);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:' . $goal->current_amount],
        ]);

        $goal->decrement('current_amount', $validated['amount']);

        return redirect()->back()->with('success', 'Saldo retirado da meta!');
    }
}
