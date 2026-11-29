<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrackingEvent extends Model
{
    use HasFactory;

    public const STATUS_EXCEPTION_LOGGED = 'EXCEPTION_LOGGED';

    public const EVENT_STATUSES = [
        Shipment::STATUS_CREATED,
        Shipment::STATUS_BOOKED,
        Shipment::STATUS_PICKED_UP,
        Shipment::STATUS_IN_TRANSIT,
        Shipment::STATUS_DELIVERED,
        self::STATUS_EXCEPTION_LOGGED,
    ];

    protected $fillable = [
        'shipment_id',
        'status',
        'location_id',
        'location_name',
        'latitude',
        'longitude',
        'occurred_at',
        'description',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'occurred_at' => 'datetime',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
