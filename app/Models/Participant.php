<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Participant extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    protected $fillable = [
        'course_id',
        'order',
        'first_name',
        'last_name',
        'email',
        'email_normalized',
        'birth_date',
        'birth_place',
        'phone',
        'notes',
        'roster_only',
        'access_expires_at',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'roster_only' => 'boolean',
        'access_expires_at' => 'datetime',
    ];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function certificate()
    {
        return $this->hasOne(Certificate::class, 'participant_id');
    }

    public function liveAccess()
    {
        return $this->hasOne(ParticipantLiveAccess::class, 'participant_id');
    }

    protected static function booted(): void
    {
        static::saving(function (Participant $participant) {
            if ($participant->isDirty('deleted_at') && $participant->deleted_at !== null) {
                $participant->email_normalized = null;

                return;
            }

            $participant->email_normalized = self::normalizeEmail($participant->email);
        });

        static::deleted(function (Participant $participant) {
            if ($participant->isForceDeleting() || $participant->email_normalized === null) {
                return;
            }

            Participant::withTrashed()
                ->whereKey($participant->getKey())
                ->update(['email_normalized' => null]);
        });
    }

    /**
     * Normalizacja e-maila do porównywania duplikatów (trim + małe litery).
     */
    public static function normalizeEmail(?string $email): ?string
    {
        if ($email === null) {
            return null;
        }
        $t = strtolower(trim($email));

        return $t === '' ? null : $t;
    }

    /**
     * Aktywny uczestnik tego kursu z tym samym znormalizowanym e-mailem (unikalność per kurs).
     */
    public static function findDuplicateInCourse(int $courseId, ?string $email, ?int $exceptParticipantId = null): ?self
    {
        $normalized = self::normalizeEmail($email);
        if ($normalized === null) {
            return null;
        }

        $query = self::query()
            ->where('course_id', $courseId)
            ->where('email_normalized', $normalized);

        if ($exceptParticipantId !== null) {
            $query->whereKeyNot($exceptParticipantId);
        }

        return $query->first();
    }

    /**
     * Normalizacja imienia lub nazwiska przy porównaniu rekordów.
     */
    public static function normalizeNamePart(?string $name): string
    {
        if ($name === null) {
            return '';
        }

        return mb_strtolower(preg_replace('/\s+/u', ' ', trim($name)));
    }

    /**
     * Sprawdź czy dostęp wygasł
     */
    public function hasExpiredAccess(): bool
    {
        if (! $this->access_expires_at) {
            return false; // Bezterminowy dostęp
        }

        // Porównujemy w UTC - czas w bazie jest zawsze w UTC
        $now = Carbon::now('UTC');
        $expiresAt = $this->access_expires_at->setTimezone('UTC');

        return $expiresAt->lt($now); // lt = less than (mniejsze niż)
    }

    /**
     * Sprawdź czy dostęp jest aktywny
     */
    public function hasActiveAccess(): bool
    {
        return ! $this->hasExpiredAccess();
    }

    /**
     * Sprawdź czy ma ograniczony czas dostępu
     */
    public function hasLimitedAccess(): bool
    {
        return $this->access_expires_at !== null;
    }

    /**
     * Pobierz pozostały czas dostępu
     */
    public function getRemainingAccessTime(): ?string
    {
        if (! $this->access_expires_at) {
            return null; // Bezterminowy dostęp
        }

        if ($this->hasExpiredAccess()) {
            return 'Wygasł';
        }

        return $this->access_expires_at->diffForHumans();
    }

    /**
     * Debug - pobierz informacje o czasie dostępu
     */
    public function getAccessDebugInfo(): array
    {
        if (! $this->access_expires_at) {
            return [
                'has_expires' => false,
                'expires_at' => null,
                'now' => now()->format('Y-m-d H:i:s'),
                'is_past' => false,
                'has_expired' => false,
            ];
        }

        return [
            'has_expires' => true,
            'expires_at' => $this->access_expires_at->format('Y-m-d H:i:s'),
            'now' => now()->format('Y-m-d H:i:s'),
            'is_past' => $this->access_expires_at->isPast(),
            'has_expired' => $this->hasExpiredAccess(),
        ];
    }
}
