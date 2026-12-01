<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseRecordingShareLink extends Model
{
    protected $fillable = [
        'course_id',
        'school_name',
        'token',
        'password_hash',
        'expires_on',
        'revoked_at',
        'play_count',
        'last_played_at',
    ];

    protected $hidden = [
        'password_hash',
        'token',
    ];

    protected $casts = [
        'expires_on' => 'date',
        'revoked_at' => 'datetime',
        'last_played_at' => 'datetime',
        'play_count' => 'integer',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function hasPassword(): bool
    {
        return trim((string) $this->password_hash) !== '';
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    /**
     * Koniec ważności: koniec wybranego dnia kalendarzowego w Europe/Warsaw.
     * Ta sama reguła jest w pnedu (App\Models\CourseRecordingShareLink).
     */
    public function accessEndsAt(): Carbon
    {
        $day = $this->expires_on?->toDateString() ?? '';

        return Carbon::parse($day, 'Europe/Warsaw')->endOfDay();
    }

    public function isExpired(?Carbon $now = null): bool
    {
        $now = ($now ?? now())->copy()->timezone('Europe/Warsaw');

        return $now->greaterThan($this->accessEndsAt());
    }

    public function isActive(?Carbon $now = null): bool
    {
        return ! $this->isRevoked() && ! $this->isExpired($now);
    }

    public function publicUrl(): ?string
    {
        $token = trim((string) $this->token);
        if ($token === '') {
            return null;
        }

        $base = rtrim((string) config('services.pnedu_frontend_url', ''), '/');
        if ($base === '') {
            return null;
        }

        return $base.'/nagranie/'.$token;
    }
}
