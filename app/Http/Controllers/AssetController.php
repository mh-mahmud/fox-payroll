<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetMaintenance;
use App\Models\AssetType;
use App\Models\Department;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AssetController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:191'],
            'status' => ['nullable', Rule::in(Asset::STATUSES)],
            'condition' => ['nullable', Rule::in(Asset::CONDITIONS)],
            'asset_type_id' => ['nullable', 'integer', 'exists:asset_types,id'],
            'purchase_from' => ['nullable', 'date'],
            'purchase_to' => ['nullable', 'date', 'after_or_equal:purchase_from'],
            'edit' => ['nullable', 'integer', 'exists:assets,id'],
        ]);

        $query = $this->filteredAssets($filters)
            ->with(['assetType', 'currentAssignment.employee'])
            ->withCount(['maintenances as scheduled_maintenance_count' => fn ($query) => $query->where('status', 'Scheduled')]);
        $counts = ['All' => Asset::count()];
        foreach (Asset::STATUSES as $status) {
            $counts[$status] = Asset::where('status', $status)->count();
        }
        $editingAsset = isset($filters['edit']) ? Asset::findOrFail($filters['edit']) : null;

        return view('assets.index', [
            'assets' => $query->latest('purchase_date')->paginate(10)->withQueryString(),
            'assetTypes' => AssetType::orderBy('name')->get(),
            'departments' => Department::query()->where('status', 1)->orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
            'counts' => $counts,
            'editingAsset' => $editingAsset,
        ]);
    }

    public function employeesByDepartment(Department $department)
    {
        abort_unless($department->status, 404);

        return response()->json(
            DB::table('employees')
                ->where('department_id', $department->id)
                ->where(function ($query) {
                    $query->whereIn('employment_status', ['Active', 'Probation'])
                        ->orWhereNull('employment_status');
                })
                ->orderBy('name')
                ->get(['id', 'name', 'employee_code'])
        );
    }

    public function dashboard()
    {
        $counts = collect(Asset::STATUSES)
            ->mapWithKeys(fn ($status) => [$status => Asset::where('status', $status)->count()]);
        $totalCount = Asset::count();
        $statusPercentages = $counts->map(
            fn ($count) => $totalCount ? round($count / $totalCount * 100) : 0
        );
        $typeCounts = AssetType::query()
            ->withCount('assets')
            ->orderBy('name')
            ->get();
        $depreciatingAssets = Asset::query()
            ->where('status', '!=', 'Disposed')
            ->get();
        $today = Carbon::today();
        $purchaseValue = 0.0;
        $accumulatedDepreciation = 0.0;
        $bookValue = 0.0;
        $monthlyDepreciation = 0.0;

        foreach ($depreciatingAssets as $asset) {
            $cost = (float) $asset->purchase_cost;
            $metrics = $asset->depreciationMetrics($today);

            $purchaseValue += $cost;
            $accumulatedDepreciation += $metrics['accumulatedDepreciation'];
            $bookValue += $metrics['currentValue'];
            if ($metrics['elapsedMonths'] < $metrics['usefulLifeMonths']) {
                $monthlyDepreciation += $metrics['monthlyDepreciation'];
            }
        }

        $assetValueHistory = collect(range(11, 0))->map(function ($monthsAgo) use ($depreciatingAssets, $today) {
            $monthEnd = $today->copy()->startOfMonth()->subMonths($monthsAgo)->endOfMonth();
            $asOf = $monthEnd->greaterThan($today) ? $today : $monthEnd;
            $value = $depreciatingAssets->sum(function (Asset $asset) use ($asOf) {
                if ($asset->purchase_date->greaterThan($asOf)) {
                    return 0;
                }

                return $asset->depreciationMetrics($asOf)['currentValue'];
            });

            return [
                'label' => $monthEnd->format('M'),
                'value' => round($value, 2),
            ];
        });

        return view('assets.dashboard', [
            'totalCount' => $totalCount,
            'counts' => $counts,
            'statusPercentages' => $statusPercentages,
            'typeCounts' => $typeCounts,
            'maxTypeCount' => max(1, (int) ($typeCounts->max('assets_count') ?? 0)),
            'recentAssignments' => AssetAssignment::query()
                ->whereNull('checkin_date')
                ->with(['employee', 'asset.assetType'])
                ->latest('checkout_date')
                ->limit(5)
                ->get(),
            'maintenanceSchedule' => AssetMaintenance::query()
                ->where('status', 'Scheduled')
                ->with('asset')
                ->orderBy('start_date')
                ->limit(5)
                ->get(),
            'assetValueHistory' => $assetValueHistory,
            'purchaseValue' => $purchaseValue,
            'accumulatedDepreciation' => $accumulatedDepreciation,
            'bookValue' => $bookValue,
            'monthlyDepreciation' => $monthlyDepreciation,
            'recentAssets' => Asset::with(['assetType', 'currentAssignment.employee'])
                ->latest()
                ->limit(10)
                ->get(),
        ]);
    }

    public function depreciation(Request $request)
    {
        $filters = $request->validate([
            'asset_type_id' => ['nullable', 'integer', 'exists:asset_types,id'],
            'purchase_from' => ['nullable', 'date'],
            'purchase_to' => ['nullable', 'date', 'after_or_equal:purchase_from'],
            'as_of' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', Rule::in([10, 25, 50, 100])],
        ]);
        $asOf = Carbon::parse($filters['as_of'] ?? now()->toDateString())->startOfDay();
        $query = Asset::query()
            ->with('assetType')
            ->where('status', '!=', 'Disposed')
            ->when($filters['asset_type_id'] ?? null, fn ($query, $typeId) => $query->where('asset_type_id', $typeId))
            ->when($filters['purchase_from'] ?? null, fn ($query, $date) => $query->whereDate('purchase_date', '>=', $date))
            ->when($filters['purchase_to'] ?? null, fn ($query, $date) => $query->whereDate('purchase_date', '<=', $date))
            ->orderBy('name');

        $reportAssets = $query->get()
            ->map(function (Asset $asset) use ($asOf) {
                $metrics = $asset->depreciationMetrics($asOf);
                $asset->setAttribute('accumulated_depreciation', $metrics['accumulatedDepreciation']);
                $asset->setAttribute('net_book_value', $metrics['currentValue']);
                $asset->setAttribute('annual_depreciation', $metrics['annualDepreciation']);
                $asset->setAttribute('depreciation', $metrics['accumulatedDepreciation']);
                $asset->setAttribute('depreciation_percentage', $metrics['depreciationPercentage']);

                return $asset;
            });
        $perPage = (int) ($filters['per_page'] ?? 10);
        $page = max(1, (int) $request->input('page', 1));
        $assets = new LengthAwarePaginator(
            $reportAssets->forPage($page, $perPage)->values(),
            $reportAssets->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('assets.depreciation', [
            'assets' => $assets,
            'asOf' => $asOf,
            'assetTypes' => AssetType::orderBy('name')->get(),
            'filters' => $filters,
            'totalCost' => $reportAssets->sum(fn ($asset) => (float) $asset->purchase_cost),
            'totalDepreciation' => $reportAssets->sum('accumulated_depreciation'),
            'totalBookValue' => $reportAssets->sum('net_book_value'),
            'totalDepreciationPercentage' => $reportAssets->sum('purchase_cost') > 0
                ? round($reportAssets->sum('accumulated_depreciation') / $reportAssets->sum('purchase_cost') * 100, 2)
                : 0,
        ]);
    }

    public function show(Request $request, Asset $asset)
    {
        $filters = $request->validate([
            'tab' => ['nullable', Rule::in(['assignments', 'maintenance', 'depreciation', 'documents'])],
        ]);
        $asset->load([
            'assetType',
            'currentAssignment.employee',
            'assignments.employee',
            'maintenances',
        ]);

        $originalCost = (float) $asset->purchase_cost;
        $metrics = $asset->depreciationMetrics(Carbon::today());

        return view('assets.show', [
            'asset' => $asset,
            'activeTab' => $filters['tab'] ?? 'assignments',
            'originalCost' => $originalCost,
            ...$metrics,
        ]);
    }

    public function image(Asset $asset)
    {
        return $this->assetFileResponse($asset->image_path);
    }

    public function document(Asset $asset)
    {
        return $this->assetFileResponse($asset->document_path);
    }

    public function store(Request $request)
    {
        $this->saveAsset($request);

        return redirect()->route('assets-list')
            ->with('success', 'Asset created successfully.');
    }

    public function update(Request $request, Asset $asset)
    {
        if ($this->hasActiveOperation($asset)) {
            return back()->withErrors([
                'asset' => 'Return or complete the active asset operation before editing it.',
            ]);
        }

        $this->saveAsset($request, $asset);

        return redirect()->route('assets-list')
            ->with('success', 'Asset updated successfully.');
    }

    public function assign(Request $request, Asset $asset)
    {
        $data = $request->validate([
            'department_id' => ['required', Rule::exists('departments', 'id')->where('status', 1)],
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'checkout_date' => ['required', 'date'],
            'expected_return_date' => ['required', 'date', 'after_or_equal:checkout_date'],
            'checkout_condition' => ['required', Rule::in(Asset::CONDITIONS)],
            'checkout_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $eligibleEmployee = DB::table('employees')
            ->where('id', $data['employee_id'])
            ->where('department_id', $data['department_id'])
            ->where(function ($query) {
                $query->whereIn('employment_status', ['Active', 'Probation'])
                    ->orWhereNull('employment_status');
            })
            ->exists();
        if (!$eligibleEmployee) {
            throw ValidationException::withMessages([
                'employee_id' => 'Select an eligible employee from the selected department.',
            ]);
        }

        return DB::transaction(function () use ($asset, $data) {
            $lockedAsset = Asset::query()->lockForUpdate()->findOrFail($asset->id);
            if ($lockedAsset->status !== 'Available' || $lockedAsset->condition === 'Damaged') {
                return back()->withErrors(['asset' => 'Only available, undamaged assets can be assigned.']);
            }

            $lockedAsset->assignments()->create($data);
            $lockedAsset->update([
                'status' => 'Assigned',
                'condition' => $data['checkout_condition'],
            ]);

            return back()->with('success', 'Asset assigned successfully.');
        });
    }

    public function returnAsset(Request $request, Asset $asset)
    {
        $data = $request->validate([
            'checkin_date' => ['required', 'date'],
            'checkin_condition' => ['required', Rule::in(Asset::CONDITIONS)],
            'checkin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        return DB::transaction(function () use ($asset, $data) {
            $lockedAsset = Asset::query()->lockForUpdate()->findOrFail($asset->id);
            $assignment = $lockedAsset->assignments()
                ->whereNull('checkin_date')
                ->latest('id')
                ->first();

            if (! $assignment) {
                return back()->withErrors(['asset' => 'This asset has no active assignment to return.']);
            }

            validator($data, [
                'checkin_date' => ['required', 'date', 'after_or_equal:'.$assignment->checkout_date->format('Y-m-d')],
            ])->validate();

            $assignment->update($data);
            $lockedAsset->update([
                'status' => 'Available',
                'condition' => $data['checkin_condition'],
            ]);

            return back()->with('success', 'Asset returned successfully.');
        });
    }

    public function scheduleMaintenance(Request $request, Asset $asset)
    {
        $data = $request->validate([
            'maintenance_type' => ['required', Rule::in(AssetMaintenance::TYPES)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'cost' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'details' => ['required', 'string', 'max:3000'],
            'supplier' => ['nullable', 'string', 'max:191'],
        ]);

        return DB::transaction(function () use ($asset, $data) {
            $lockedAsset = Asset::query()->lockForUpdate()->findOrFail($asset->id);
            if ($lockedAsset->status !== 'Available') {
                return back()->withErrors(['asset' => 'Only available assets can be scheduled for maintenance.']);
            }

            $lockedAsset->maintenances()->create($data);
            $lockedAsset->update(['status' => 'Under Maintenance']);

            return back()->with('success', 'Asset maintenance scheduled successfully.');
        });
    }

    public function completeMaintenance(Asset $asset)
    {
        return DB::transaction(function () use ($asset) {
            $lockedAsset = Asset::query()->lockForUpdate()->findOrFail($asset->id);
            $maintenance = $lockedAsset->maintenances()
                ->where('status', 'Scheduled')
                ->latest('id')
                ->first();

            if ($lockedAsset->status !== 'Under Maintenance' || ! $maintenance) {
                return back()->withErrors(['asset' => 'This asset has no scheduled maintenance to complete.']);
            }

            $maintenance->update(['status' => 'Completed']);
            $lockedAsset->update(['status' => 'Available']);

            return back()->with('success', 'Maintenance completed and asset marked available.');
        });
    }

    public function destroy(Asset $asset)
    {
        if ($this->hasActiveOperation($asset)) {
            return back()->withErrors([
                'asset' => 'Return or complete the active asset operation before deleting this asset.',
            ]);
        }

        $imagePath = $asset->image_path;
        $documentPath = $asset->document_path;
        $asset->delete();
        foreach ([$imagePath, $documentPath] as $path) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
        }

        return redirect()->route('assets-list')->with('success', 'Asset deleted successfully.');
    }

    public function import(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:5120']]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        if ($handle === false) {
            throw ValidationException::withMessages(['file' => 'The uploaded CSV file could not be opened.']);
        }

        try {
            return DB::transaction(function () use ($handle) {
                $expectedHeader = ['Name', 'Asset Type', 'Serial Number', 'Asset Code', 'Purchase Date', 'Purchase Cost', 'Status', 'Condition', 'Location'];
                $header = fgetcsv($handle);
                if (! $header || array_map('strtolower', array_map('trim', $header)) !== array_map('strtolower', $expectedHeader)) {
                    throw ValidationException::withMessages([
                        'file' => 'CSV headers must be: '.implode(', ', $expectedHeader).'.',
                    ]);
                }

                $errors = [];
                $seenSerials = [];
                $seenCodes = [];
                $imported = 0;
                $rowNumber = 1;
                while (($row = fgetcsv($handle)) !== false) {
                    $rowNumber++;
                    if ($row === [null] || count(array_filter($row, fn ($value) => trim((string) $value) !== '')) === 0) {
                        continue;
                    }
                    if ($rowNumber > 501) {
                        $errors['file'][] = 'CSV imports are limited to 500 asset rows.';
                        break;
                    }

                    $row = array_pad(array_slice($row, 0, count($expectedHeader)), count($expectedHeader), '');
                    [$name, $typeName, $serial, $code, $purchaseDate, $purchaseCost, $status, $condition, $location] = array_map('trim', $row);
                    $assetType = AssetType::where('name', $typeName)->first();
                    if (! $assetType) {
                        $errors["file"][] = "Row {$rowNumber}: asset type '{$typeName}' does not exist.";
                        continue;
                    }

                    $rowErrors = validator([
                        'name' => $name,
                        'serial_number' => $serial,
                        'asset_code' => $code,
                        'purchase_date' => $purchaseDate,
                        'purchase_cost' => $purchaseCost,
                        'status' => $status,
                        'condition' => $condition,
                        'location' => $location,
                    ], [
                        'name' => ['required', 'string', 'max:191'],
                        'serial_number' => ['required', 'string', 'max:191'],
                        'asset_code' => ['required', 'string', 'max:191'],
                        'purchase_date' => ['required', 'date'],
                        'purchase_cost' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
                        'status' => ['required', Rule::in(Asset::STATUSES)],
                        'condition' => ['required', Rule::in(Asset::CONDITIONS)],
                        'location' => ['required', 'string', 'max:191'],
                    ])->errors();

                    if (Asset::where('serial_number', $serial)->exists() || isset($seenSerials[$serial])) {
                        $rowErrors->add('serial_number', 'The serial number already exists.');
                    }
                    if (Asset::where('asset_code', $code)->exists() || isset($seenCodes[$code])) {
                        $rowErrors->add('asset_code', 'The asset code already exists.');
                    }
                    if ($rowErrors->isNotEmpty()) {
                        foreach ($rowErrors->all() as $message) {
                            $errors['file'][] = "Row {$rowNumber}: {$message}";
                        }
                        continue;
                    }

                    Asset::create([
                        'asset_type_id' => $assetType->id,
                        'name' => $name,
                        'serial_number' => $serial,
                        'asset_code' => $code,
                        'purchase_date' => $purchaseDate,
                        'purchase_cost' => $purchaseCost,
                        'status' => $status,
                        'condition' => $condition,
                        'location' => $location ?: null,
                    ]);
                    $seenSerials[$serial] = true;
                    $seenCodes[$code] = true;
                    $imported++;
                }

                if ($errors) {
                    throw ValidationException::withMessages($errors);
                }
                if ($imported === 0) {
                    throw ValidationException::withMessages(['file' => 'The CSV file contains no asset rows to import.']);
                }

                return redirect()->route('assets-list')
                    ->with('success', "{$imported} assets imported successfully.");
            });
        } finally {
            fclose($handle);
        }
    }

    public function export(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:191'],
            'status' => ['nullable', Rule::in(Asset::STATUSES)],
            'condition' => ['nullable', Rule::in(Asset::CONDITIONS)],
            'asset_type_id' => ['nullable', 'integer', 'exists:asset_types,id'],
            'purchase_from' => ['nullable', 'date'],
            'purchase_to' => ['nullable', 'date', 'after_or_equal:purchase_from'],
        ]);

        $assets = $this->filteredAssets($filters)->with('assetType')->orderBy('name')->get();

        return response()->streamDownload(function () use ($assets) {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Name', 'Asset Type', 'Serial Number', 'Asset Code', 'Purchase Date', 'Purchase Cost', 'Status', 'Condition', 'Location']);
            foreach ($assets as $asset) {
                fputcsv($output, [
                    $asset->name,
                    $asset->assetType->name,
                    $asset->serial_number,
                    $asset->asset_code,
                    $asset->purchase_date->format('Y-m-d'),
                    $asset->purchase_cost,
                    $asset->status,
                    $asset->condition,
                    $asset->location,
                ]);
            }
            fclose($output);
        }, 'assets-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    private function filteredAssets(array $filters)
    {
        return Asset::query()
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('asset_code', 'like', "%{$search}%")
                        ->orWhere('serial_number', 'like', "%{$search}%")
                        ->orWhereHas('assetType', fn ($types) => $types->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['condition'] ?? null, fn ($query, $condition) => $query->where('condition', $condition))
            ->when($filters['asset_type_id'] ?? null, fn ($query, $typeId) => $query->where('asset_type_id', $typeId))
            ->when($filters['purchase_from'] ?? null, fn ($query, $date) => $query->whereDate('purchase_date', '>=', $date))
            ->when($filters['purchase_to'] ?? null, fn ($query, $date) => $query->whereDate('purchase_date', '<=', $date));
    }

    private function validatedAttributes(Request $request, ?Asset $asset = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'asset_type_id' => ['required', 'exists:asset_types,id'],
            'serial_number' => ['required', 'string', 'max:191', Rule::unique('assets', 'serial_number')->ignore($asset?->id)],
            'asset_code' => ['required', 'string', 'max:191', Rule::unique('assets', 'asset_code')->ignore($asset?->id)],
            'purchase_date' => ['required', 'date'],
            'purchase_cost' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'status' => ['required', Rule::in(Asset::STATUSES)],
            'condition' => ['required', Rule::in(Asset::CONDITIONS)],
            'location' => ['required', 'string', 'max:191'],
            'description' => ['nullable', 'string', 'max:3000'],
            'supplier' => ['nullable', 'string', 'max:191'],
            'warranty_information' => ['nullable', 'string', 'max:2000'],
            'warranty_expiry_date' => ['nullable', 'date', 'after_or_equal:purchase_date'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:5120'],
            'depreciation_method' => ['required', Rule::in(Asset::DEPRECIATION_METHODS)],
            'useful_life_years' => ['required', 'integer', 'min:1', 'max:100'],
            'salvage_value' => ['required', 'numeric', 'min:0', 'lte:purchase_cost', 'max:999999999999.99'],
        ]);
    }

    private function saveAsset(Request $request, ?Asset $asset = null): void
    {
        $data = $this->validatedAttributes($request, $asset);
        $image = $data['image'] ?? null;
        $document = $data['document'] ?? null;
        unset($data['image'], $data['document']);

        $oldPaths = [];
        if ($image) {
            $data['image_path'] = $image->store('assets/images', 'public');
            if ($asset?->image_path) {
                $oldPaths[] = $asset->image_path;
            }
        }
        if ($document) {
            $data['document_path'] = $document->store('assets/documents', 'public');
            if ($asset?->document_path) {
                $oldPaths[] = $asset->document_path;
            }
        }

        if ($asset) {
            $asset->update($data);
        } else {
            Asset::create($data);
        }

        foreach ($oldPaths as $path) {
            Storage::disk('public')->delete($path);
        }
    }

    private function hasActiveOperation(Asset $asset): bool
    {
        return $asset->currentAssignment()->exists()
            || $asset->maintenances()->where('status', 'Scheduled')->exists();
    }

    private function assetFileResponse(?string $path)
    {
        abort_unless($path && Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path);
    }
}
