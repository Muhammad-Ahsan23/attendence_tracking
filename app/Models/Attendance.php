<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class Attendance extends Model
{
    protected $fillable = [
        'user_id', 'date', 'check_in_time', 'check_out_time',
        'status', 'is_late', 'is_next_day_mark', 'reason_provided',
        'late_reason', 'reason_status', 'admin_remark',
        'check_in_ip', 'check_out_ip', 'is_holiday',
        'checkout_note', 'checkout_mood',
    ];

    protected $casts = [
        'date'             => 'date',
        'check_in_time'    => 'datetime',
        'check_out_time'   => 'datetime',
        'is_late'          => 'boolean',
        'is_next_day_mark' => 'boolean',
        'reason_provided'  => 'boolean',
        'is_holiday'       => 'boolean',
    ];

    const MOODS = [
        'great'    => ['emoji' => '😄', 'label' => 'Great',    'color' => '#10b981'],
        'good'     => ['emoji' => '🙂', 'label' => 'Good',     'color' => '#3b82f6'],
        'okay'     => ['emoji' => '😐', 'label' => 'Okay',     'color' => '#f59e0b'],
        'tired'    => ['emoji' => '😴', 'label' => 'Tired',    'color' => '#8b5cf6'],
        'stressed' => ['emoji' => '😤', 'label' => 'Stressed', 'color' => '#ef4444'],
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ── Dynamic time helpers (read from DB via OfficeSetting) ────────────────

    public static function lateThreshold(): Carbon
    {
        return OfficeSetting::todayAt('late_threshold_time', '17:30');
    }

    public static function checkinCutoff(): Carbon
    {
        return OfficeSetting::todayAt('checkin_cutoff_time', '18:00');
    }

    public static function nextDayWindowEnd(): int
    {
        $time = OfficeSetting::get('next_day_window_end', '02:00');
        return (int) explode(':', $time)[0];
    }

    public static function checkoutFeedbackRequired(): bool
    {
        return (bool) OfficeSetting::get('checkout_feedback_required', false);
    }

    // ── Business logic ────────────────────────────────────────────────────────

    public static function isLate(Carbon $time): bool
    {
        return $time->greaterThan(static::lateThreshold());
    }

    public static function canCheckIn(Carbon $now, ?Carbon $forDate = null): array
    {
        $forDate = $forDate ?? $now->copy()->startOfDay();
        $sameDay = $forDate->isSameDay($now);

        if ($sameDay) {
            $cutoff = static::checkinCutoff();
            if ($now->greaterThanOrEqualTo($cutoff)) {
                $cutoffStr = $cutoff->format('h:i A');
                return [
                    'allowed'  => false,
                    'next_day' => false,
                    'message'  => "{$cutoffStr} ke baad aaj ki attendance nahi lag sakti.",
                    'reason'   => "{$cutoffStr} ke baad aaj ki attendance nahi lag sakti.",
                ];
            }
            return ['allowed' => true, 'next_day' => false, 'message' => '', 'reason' => ''];
        }

        $yesterday     = $now->copy()->subDay()->startOfDay();
        $isPreviousDay = $forDate->isSameDay($yesterday);
        $windowEnd     = static::nextDayWindowEnd();

        if ($isPreviousDay && $now->hour < $windowEnd) {
            return [
                'allowed'  => true,
                'next_day' => true,
                'message'  => 'Aap kal ki attendance laga rahe hain. Valid reason dena zaroori hai.',
                'reason'   => 'Aap kal ki attendance laga rahe hain. Valid reason dena zaroori hai.',
            ];
        }

        return [
            'allowed'  => false,
            'next_day' => false,
            'message'  => 'Is waqt attendance nahi lag sakti.',
            'reason'   => 'Is waqt attendance nahi lag sakti.',
        ];
    }

    // ── Accessors ─────────────────────────────────────────────────────────────

    public function getWorkingHoursAttribute(): ?string
    {
        if (!$this->check_in_time || !$this->check_out_time) return null;
        $diff = $this->check_in_time->diff($this->check_out_time);
        return $diff->format('%H:%I');
    }

    public function getWorkingMinutesAttribute(): ?int
    {
        if (!$this->check_in_time || !$this->check_out_time) return null;
        return (int) $this->check_in_time->diffInMinutes($this->check_out_time);
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'present'  => 'success',
            'late'     => 'warning',
            'absent'   => 'danger',
            'holiday'  => 'info',
            'half_day' => 'secondary',
            default    => 'secondary',
        };
    }

    public function getMoodDataAttribute(): ?array
    {
        return $this->checkout_mood ? (static::MOODS[$this->checkout_mood] ?? null) : null;
    }

    public function scopeForMonth($query, int $month, int $year)
    {
        return $query->whereMonth('date', $month)->whereYear('date', $year);
    }

    public function scopePending($query)
    {
        return $query->where('reason_status', 'pending');
    }
}
