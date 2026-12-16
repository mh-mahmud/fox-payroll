<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetMaintenance extends Model
{
    public const TYPES = ['Repair', 'Preventive', 'Calibration', 'Software Update', 'Hardware Upgrade'];

    protected $fillable = [
        'asset_id',
        'maintenance_type',
        'start_date',
        'end_date',
        'cost',
        'details',
        'supplier',
        'status',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'cost' => 'decimal:2',
    ];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }
}
