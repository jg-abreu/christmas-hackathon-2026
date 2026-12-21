<?php

namespace App\Models;

use App\Support\EditKey;
use App\Support\Geo;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * One walk through an area at night: a planned group walk, or one person
 * reporting the route they already take. It holds no personal data, only
 * the area, when it was walked and how many people took part.
 *
 * @property string $id
 * @property string $area_name
 * @property string|null $neighborhood
 * @property array<string, int>|null $ratings
 * @property \Illuminate\Support\Carbon $walked_at
 * @property string $walk_type
 * @property int $participants
 * @property string|null $previous_id
 * @property bool $is_demo
 * @property string $edit_key_hash
 * @property \Illuminate\Support\Carbon|null $finished_at
 * @property \Illuminate\Support\Carbon|null $published_at
 */
class Audit extends Model
{
    use HasUuids;

    public const GROUP = 'group';

    public const ROUTE = 'route';

    /** More than this in one walk is almost surely not a real audit. */
    public const MAX_POINTS = 100;

    /** GPS points of one walk are never further apart than this. */
    public const MAX_SPREAD_METERS = 2000;

    protected $fillable = ['area_name', 'neighborhood', 'walked_at', 'walk_type', 'participants', 'previous_id'];

    protected $hidden = ['edit_key_hash'];

    protected function casts(): array
    {
        return [
            'walked_at' => 'datetime',
            'finished_at' => 'datetime',
            'published_at' => 'datetime',
            'withdrawn_at' => 'datetime',
            'participants' => 'integer',
            'ratings' => 'array',
            'is_demo' => 'boolean',
        ];
    }

    /**
     * Creates the audit and returns the edit key, which is shown once and never stored in clear.
     *
     * @return array{0: Audit, 1: string}
     */
    public static function start(array $attributes): array
    {
        $key = EditKey::generate();
        $audit = new self($attributes);
        if ($audit->walk_type === self::ROUTE) {
            $audit->participants = 1;
        }
        $audit->edit_key_hash = EditKey::hash($key);
        $audit->save();

        return [$audit, $key];
    }

    public function points(): HasMany
    {
        return $this->hasMany(Point::class)->orderBy('created_at')->orderBy('id');
    }

    public function previous(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_id');
    }

    public function acceptsKey(?string $key): bool
    {
        return EditKey::matches($key, $this->edit_key_hash);
    }

    public function isFinished(): bool
    {
        return $this->finished_at !== null;
    }

    /** How the group rated a checklist item at the end of the walk, or null if it wasn't asked. */
    public function rating(string $category): ?int
    {
        $value = $this->ratings[$category] ?? null;

        // 0 is "Não sei dizer": asked, but no answer to show or to count.
        return $value === null || (int) $value === 0 ? null : (int) $value;
    }

    /** Whether the group answered "Não sei dizer" for this checklist item. */
    public function answeredDontKnow(string $category): bool
    {
        return isset($this->ratings[$category]) && (int) $this->ratings[$category] === 0;
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null;
    }

    public function isRoute(): bool
    {
        return $this->walk_type === self::ROUTE;
    }

    public function addPoint(array $attributes): Point
    {
        $this->ensureOpen();
        $severity = (int) $attributes['severity'];
        if ($severity < 1 || $severity > 3) {
            throw new LogicException('Severity must be between 1 and 3');
        }
        $hasCoordinates = isset($attributes['latitude'], $attributes['longitude']);
        $reference = trim((string) ($attributes['reference'] ?? ''));
        if (! $hasCoordinates && $reference === '') {
            throw new LogicException('A point needs a location or a reference');
        }
        if ($this->points()->count() >= self::MAX_POINTS) {
            throw new LogicException('An audit has at most '.self::MAX_POINTS.' points');
        }
        if ($hasCoordinates && ! $this->isNearOtherPoints((float) $attributes['latitude'], (float) $attributes['longitude'])) {
            throw new LogicException('A point is too far from the other points of this audit');
        }
        $note = trim((string) ($attributes['note'] ?? ''));
        $values = [
            'category' => $attributes['category'],
            'severity' => $severity,
            'latitude' => $hasCoordinates ? (float) $attributes['latitude'] : null,
            'longitude' => $hasCoordinates ? (float) $attributes['longitude'] : null,
            'reference' => $reference === '' ? null : $reference,
            'note' => $note === '' ? null : $note,
        ];

        return $this->sameRecentPoint($values) ?? $this->points()->create($values);
    }

    /** Seconds in which the same point sent twice counts as one (a double tap on "Salvar"). */
    public const DUPLICATE_SECONDS = 30;

    /** A point with exactly the same answers saved a moment ago, if there is one. */
    private function sameRecentPoint(array $values): ?Point
    {
        return $this->points()->where('created_at', '>=', now()->subSeconds(self::DUPLICATE_SECONDS))->get()
            ->first(fn (Point $p) => $p->category === $values['category']
                && (int) $p->severity === $values['severity']
                && $p->reference === $values['reference']
                && $p->note === $values['note']
                && ($p->latitude === null ? null : (float) $p->latitude) === $values['latitude']
                && ($p->longitude === null ? null : (float) $p->longitude) === $values['longitude']);
    }

    /** Whether a GPS point is within MAX_SPREAD_METERS of every other GPS point of this audit. */
    public function isNearOtherPoints(float $latitude, float $longitude): bool
    {
        return $this->points()->whereNotNull('latitude')->get()
            ->every(fn (Point $p) => Geo::meters($p->latitude, $p->longitude, $latitude, $longitude) <= self::MAX_SPREAD_METERS);
    }

    public function removePoint(string $pointId): void
    {
        $this->ensureOpen();
        $this->points()->whereKey($pointId)->delete();
    }

    /** @param  array<string, int>|null  $ratings  category id => 1 (fine) to 3 (bad) */
    public function finish(?array $ratings = null): void
    {
        if (! $this->isFinished()) {
            $this->ratings = $ratings;
            $this->finished_at = now();
            // The walk happened by the time it's finished, even if the form was filled in ahead.
            if ($this->walked_at->isFuture()) {
                $this->walked_at = now();
            }
            $this->save();
        }
    }

    /** Only a finished audit can be published; points are never shown while the walk is going on. */
    public function publish(): void
    {
        if (! $this->isFinished()) {
            throw new LogicException('Only a finished audit can be published');
        }
        if (! $this->isPublished()) {
            $this->published_at = now();
            $this->withdrawn_at = null;
            $this->save();
        }
    }

    /** Takes the audit off the panel, the weekly report and Open311; its read-only link stops working too. */
    public function unpublish(): void
    {
        if ($this->isPublished()) {
            $this->published_at = null;
            $this->withdrawn_at = now();
            $this->save();
        }
    }

    public function isWithdrawn(): bool
    {
        return $this->withdrawn_at !== null && ! $this->isPublished();
    }

    private function ensureOpen(): void
    {
        if ($this->isFinished()) {
            throw new LogicException('This audit is finished and can no longer change');
        }
    }
}
