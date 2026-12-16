<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Asset extends Model
{
    public const STATUSES = ['Available', 'Assigned', 'Under Maintenance', 'Disposed'];
    public const CONDITIONS = ['Good', 'Fair', 'Poor', 'Damaged'];
    public const DEPRECIATION_METHODS = ['No Depreciation', 'Straight Line', 'Reducing Balance'];
    public const DEFAULT_USEFUL_LIFE_YEARS = 5;
    public const DEFAULT_SALVAGE_VALUE = 0;
    public const DEFAULT_DEPRECIATION_METHOD = 'Straight Line';

    protected $attributes = [
        'status' => 'Available',
        'condition' => 'Good',
        'depreciation_method' => self::DEFAULT_DEPRECIATION_METHOD,
        'useful_life_years' => self::DEFAULT_USEFUL_LIFE_YEARS,
        'salvage_value' => self::DEFAULT_SALVAGE_VALUE,
    ];

    protected $fillable = [
        'asset_type_id',
        'name',
        'serial_number',
        'asset_code',
        'purchase_date',
        'purchase_cost',
        'status',
        'condition',
        'location',
        'description',
        'supplier',
        'warranty_information',
        'warranty_expiry_date',
        'image_path',
        'document_path',
        'depreciation_method',
        'useful_life_years',
        'salvage_value',
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'warranty_expiry_date' => 'date',
        'purchase_cost' => 'decimal:2',
        'useful_life_years' => 'integer',
        'salvage_value' => 'decimal:2',
    ];

    public function assetType(): BelongsTo
    {
        return $this->belongsTo(AssetType::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(AssetAssignment::class);
    }

    public function currentAssignment(): HasOne
    {
        return $this->hasOne(AssetAssignment::class)->whereNull('checkin_date')->latestOfMany();
    }

    public function maintenances(): HasMany
    {
        return $this->hasMany(AssetMaintenance::class);
    }

    public function depreciationMetrics(Carbon $asOf): array
    {
        $cost = (float) $this->purchase_cost;
        $salvageValue = min($cost, (float) $this->salvage_value);
        $usefulLifeYears = max(1, (int) $this->useful_life_years);
        $usefulLifeMonths = $usefulLifeYears * 12;
        $elapsedMonths = max(0, (int) $this->purchase_date->diffInMonths($asOf, false));
        $elapsedLifeMonths = min($elapsedMonths, $usefulLifeMonths);
        $hasUsefulLifeRemaining = $elapsedMonths < $usefulLifeMonths;
        $depreciableAmount = max(0, $cost - $salvageValue);
        $method = $this->depreciation_method ?: self::DEFAULT_DEPRECIATION_METHOD;

        if ($method === 'No Depreciation') {
            $accumulatedDepreciation = 0.0;
            $annualDepreciation = 0.0;
            $currentValue = $cost;
        } elseif ($method === 'Reducing Balance') {
            $annualRate = min(1, 2 / $usefulLifeYears);
            $wholeYears = intdiv($elapsedLifeMonths, 12);
            $partialYearMonths = $elapsedLifeMonths % 12;
            $bookValue = $cost
                * ((1 - $annualRate) ** $wholeYears)
                * (1 - $annualRate * $partialYearMonths / 12);
            $currentValue = max($salvageValue, round($bookValue, 2));
            $accumulatedDepreciation = min($depreciableAmount, round($cost - $currentValue, 2));
            $annualDepreciation = $hasUsefulLifeRemaining
                ? min(max(0, $currentValue - $salvageValue), round($currentValue * $annualRate, 2))
                : 0.0;
        } else {
            $accumulatedDepreciation = min(
                $depreciableAmount,
                round($depreciableAmount * $elapsedLifeMonths / $usefulLifeMonths, 2)
            );
            $currentValue = max($salvageValue, round($cost - $accumulatedDepreciation, 2));
            $annualDepreciation = $hasUsefulLifeRemaining
                ? round($depreciableAmount / $usefulLifeYears, 2)
                : 0.0;
        }

        return [
            'usefulLifeYears' => $usefulLifeYears,
            'usefulLifeMonths' => $usefulLifeMonths,
            'salvageValue' => $salvageValue,
            'depreciableAmount' => $depreciableAmount,
            'elapsedMonths' => $elapsedMonths,
            'accumulatedDepreciation' => $accumulatedDepreciation,
            'currentValue' => $currentValue,
            'depreciationPercentage' => $cost > 0 ? round($accumulatedDepreciation / $cost * 100, 1) : 0,
            'lifeConsumedPercentage' => round(min($elapsedMonths, $usefulLifeMonths) / $usefulLifeMonths * 100, 1),
            'annualDepreciation' => $annualDepreciation,
            'monthlyDepreciation' => round($annualDepreciation / 12, 2),
        ];
    }
}
