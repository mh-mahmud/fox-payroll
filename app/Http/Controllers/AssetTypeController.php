<?php

namespace App\Http\Controllers;

use App\Models\AssetType;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AssetTypeController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:191'],
        ]);

        $editingAssetType = $request->query('edit')
            ? AssetType::findOrFail($request->query('edit'))
            : null;

        $assetTypes = AssetType::query()
            ->withCount('assets')
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(fn ($query) => $query
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%"));
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('asset_types.index', compact('assetTypes', 'editingAssetType'));
    }

    public function store(Request $request)
    {
        AssetType::create($this->validatedAttributes($request));

        return redirect()->route('asset-types.index')
            ->with('success', 'Asset type created successfully.');
    }

    public function update(Request $request, AssetType $assetType)
    {
        $assetType->update($this->validatedAttributes($request, $assetType));

        return redirect()->route('asset-types.index')
            ->with('success', 'Asset type updated successfully.');
    }

    public function destroy(AssetType $assetType)
    {
        if ($assetType->assets()->exists()) {
            return back()->withErrors([
                'asset_type' => 'This asset type cannot be deleted while assets use it.',
            ]);
        }

        $assetType->delete();

        return redirect()->route('asset-types.index')
            ->with('success', 'Asset type deleted successfully.');
    }

    private function validatedAttributes(Request $request, ?AssetType $assetType = null): array
    {
        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:191',
                Rule::unique('asset_types', 'name')->ignore($assetType?->id),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
