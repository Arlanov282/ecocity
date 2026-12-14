<?php

namespace App\Models;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Event extends Model
{
    /** status, cancel_reason, image, version меняются только сервисами. */
    protected $fillable = [
        'title', 'direction_id', 'description', 'starts_at', 'ends_at', 'address', 'capacity',
        'registration_starts_at', 'registration_ends_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'registration_starts_at' => 'immutable_datetime',
            'registration_ends_at' => 'immutable_datetime',
            'status' => EventStatus::class,
            'capacity' => 'integer',
            'version' => 'integer',
        ];
    }

    public function direction(): BelongsTo
    {
        return $this->belongsTo(Direction::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function statusChanges(): HasMany
    {
        return $this->hasMany(EventStatusChange::class)->orderBy('created_at')->orderBy('id');
    }

    /** Агрегат: количество людей в подтверждённых регистрациях по каждому мероприятию. */
    public static function occupiedAggregate(): \Illuminate\Database\Query\Builder
    {
        return DB::table('registration_members')
            ->join('registrations', 'registrations.id', '=', 'registration_members.registration_id')
            ->where('registrations.status', RegistrationStatus::Confirmed->value)
            ->groupBy('registrations.event_id')
            ->selectRaw('registrations.event_id, COUNT(*) AS occupied');
    }

    /**
     * Добавляет к выборке столбцы occupied_seats и free_seats.
     * Занятые места считаются одним агрегирующим подзапросом (LEFT JOIN по производной таблице),
     * поэтому число SQL-запросов не зависит от количества мероприятий (нет N+1).
     */
    public function scopeWithSeats(Builder $q): Builder
    {
        if ($q->getQuery()->columns === null) {
            $q->select('events.*');
        }

        return $q->leftJoinSub(self::occupiedAggregate(), 'seats', 'seats.event_id', '=', 'events.id')
            ->selectRaw('COALESCE(seats.occupied, 0) AS occupied_seats')
            ->selectRaw('GREATEST(0, events.capacity - COALESCE(seats.occupied, 0)) AS free_seats');
    }

    public function scopeVisibleTo(Builder $q, ?User $user): Builder
    {
        if ($user?->isAdmin()) {
            return $q;
        }

        return $q->where('events.status', '!=', EventStatus::Draft->value);
    }

    /** Количество занятых мест (из подзапроса либо отдельным запросом). */
    public function occupiedSeats(): int
    {
        if (array_key_exists('occupied_seats', $this->attributes)) {
            return (int) $this->attributes['occupied_seats'];
        }

        return (int) DB::table('registration_members')
            ->join('registrations', 'registrations.id', '=', 'registration_members.registration_id')
            ->where('registrations.event_id', $this->id)
            ->where('registrations.status', RegistrationStatus::Confirmed->value)
            ->count();
    }

    public function freeSeats(): int
    {
        return max(0, $this->capacity - $this->occupiedSeats());
    }

    public function isRegistrationPeriodNow(): bool
    {
        $now = now();

        return $now->greaterThanOrEqualTo($this->registration_starts_at) && $now->lessThanOrEqualTo($this->registration_ends_at);
    }

    /** Регистрация реально открыта: статус «Регистрация открыта» и текущее время внутри периода. */
    public function isRegistrationOpenNow(): bool
    {
        return $this->status === EventStatus::Open && $this->isRegistrationPeriodNow();
    }

    public function durationLabel(): string
    {
        $minutes = (int) $this->starts_at->diffInMinutes($this->ends_at);
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return trim(($h ? $h.' ч ' : '').($m ? $m.' мин' : ''));
    }

    public function excerpt(int $limit = 200): string
    {
        return self::cutText($this->description, $limit);
    }

    /** Описание для meta description: без тегов, не более 160 символов, обрезка по границе слова с «…». */
    public function metaDescription(): string
    {
        return self::cutText($this->description, 160);
    }

    public static function cutText(?string $text, int $limit): string
    {
        $plain = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $text)) ?? '');
        if (mb_strlen($plain) <= $limit) {
            return $plain;
        }
        $cut = mb_substr($plain, 0, $limit - 1);
        $space = mb_strrpos($cut, ' ');
        if ($space !== false && $space > $limit / 2) {
            $cut = mb_substr($cut, 0, $space);
        }

        return rtrim($cut, ' ,.;:-—').'…';
    }

    public function imageUrl(string $size = 'preview'): string
    {
        if ($this->image) {
            return Storage::disk('public')->url('events/'.$this->image.'-'.($size === 'full' ? 'full' : 'preview').'.webp');
        }

        return $this->direction?->placeholderUrl() ?? asset('images/placeholders/parks.jpg');
    }

    public static function newImageName(): string
    {
        return Str::lower(Str::random(32));
    }
}
