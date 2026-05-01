<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable, SoftDeletes;

    protected $fillable = [
        'name', 'email', 'password', 'role',
        'team_id', 'employee_id', 'phone', 'is_active',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'is_active'         => 'boolean',
        'email_verified_at' => 'datetime',
        'deleted_at'        => 'datetime',
    ];

    // ── Relationships ────────────────────────────────────────────────────────

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function todayAttendance(): ?Attendance
    {
        return $this->attendances()->whereDate('date', today())->first();
    }

    public function monthlyStats(int $month = null, int $year = null): array
    {
        $month = $month ?? now()->month;
        $year  = $year  ?? now()->year;

        $records = $this->attendances()
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->get();

        return [
            'present'  => $records->whereIn('status', ['present'])->count(),
            'late'     => $records->where('is_late', true)->count(),
            'absent'   => $records->where('status', 'absent')->count(),
            'holiday'  => $records->where('is_holiday', true)->count(),
            'half_day' => $records->where('status', 'half_day')->count(),
        ];
    }
}
