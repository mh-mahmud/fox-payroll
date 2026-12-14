<?php

namespace App\Http\Controllers;

use App\Models\SalaryComponent;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SalaryComponentController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:191'],
            'type' => ['nullable', Rule::in(['earning', 'deduction'])],
            'calculation_type' => ['nullable', Rule::in(['fixed', 'percentage'])],
            'status' => ['nullable', Rule::in(['Active', 'Inactive'])],
        ]);

        $components = SalaryComponent::query()
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->when($filters['calculation_type'] ?? null, fn ($query, $type) => $query->where('calculation_type', $type))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('salary_components.index', [
            'components' => $components,
            'editingComponent' => null,
        ]);
    }

    public function edit(SalaryComponent $salaryComponent)
    {
        return view('salary_components.index', [
            'components' => SalaryComponent::query()->orderBy('name')->paginate(10),
            'editingComponent' => $salaryComponent,
        ]);
    }

    public function store(Request $request)
    {
        $component = SalaryComponent::create($this->validatedAttributes($request));

        return redirect()->route('salary-components.index')
            ->with('success', "{$component->name} component created successfully.");
    }

    public function update(Request $request, SalaryComponent $salaryComponent)
    {
        $validated = $this->validatedAttributes($request, $salaryComponent);

        if ($salaryComponent->status === 'Active'
            && $validated['status'] === 'Inactive'
            && $salaryComponent->employeeSalaries()->exists()) {
            return back()->withErrors([
                'component' => 'Remove this component from employee salaries before deactivating it.',
            ])->withInput();
        }

        $salaryComponent->update($validated);

        return redirect()->route('salary-components.index')
            ->with('success', 'Salary component updated successfully.');
    }

    public function toggleStatus(SalaryComponent $salaryComponent)
    {
        if ($salaryComponent->status === 'Active' && $salaryComponent->employeeSalaries()->exists()) {
            return back()->withErrors([
                'component' => 'Remove this component from employee salaries before deactivating it.',
            ]);
        }

        $salaryComponent->update([
            'status' => $salaryComponent->status === 'Active' ? 'Inactive' : 'Active',
        ]);

        return back()->with('success', 'Salary component status updated.');
    }

    public function destroy(SalaryComponent $salaryComponent)
    {
        if ($salaryComponent->employeeSalaries()->exists()) {
            return back()->withErrors([
                'component' => 'Remove this component from employee salaries before deleting it.',
            ]);
        }

        $salaryComponent->delete();

        return redirect()->route('salary-components.index')
            ->with('success', 'Salary component deleted successfully.');
    }

    private function validatedAttributes(Request $request, ?SalaryComponent $component = null): array
    {
        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:191',
                Rule::unique('salary_components', 'name')->ignore($component?->id),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'type' => ['required', Rule::in(['earning', 'deduction'])],
            'calculation_type' => ['required', Rule::in(['fixed', 'percentage'])],
            'amount' => [
                'required',
                'numeric',
                'min:0',
                $request->input('calculation_type') === 'percentage' ? 'max:1000' : 'max:999999999999.99',
            ],
            'status' => ['required', Rule::in(['Active', 'Inactive'])],
        ]);
    }
}
