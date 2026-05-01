<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class OfficeHoliday extends Model
{
    protected $fillable = ['name', 'date', 'description', 'is_active', 'created_by'];

    protected $casts = [
        'date'      => 'date',
        'is_active' => 'boolean',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Check if a given date is an active holiday.
     */
    public static function isHoliday(Carbon $date): bool
    {
        return static::where('date', $date->toDateString())
            ->where('is_active', true)
            ->exists();
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeUpcoming($query)
    {
        return $query->where('date', '>=', today())->orderBy('date');
    }
}
