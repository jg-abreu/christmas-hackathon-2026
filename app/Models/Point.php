<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A problem marked during the walk: where, which checklist category,
 * how serious (1 to 3) and a short note.
 *
 * @property string $id
 * @property string $category
 * @property int $severity
 * @property float|null $latitude
 * @property float|null $longitude
 * @property string|null $reference
 * @property string|null $note
 */
class Point extends Model
{
    use HasUuids;

    /** How severity reads on screen, the same words the group picked when marking. */
    public const SEVERITY_LABELS = [1 => 'Incomoda', 2 => 'Preocupa', 3 => 'Evito passar'];

    protected $fillable = ['category', 'severity', 'latitude', 'longitude', 'reference', 'note'];

    protected function casts(): array
    {
        return [
            'severity' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function audit(): BelongsTo
    {
        return $this->belongsTo(Audit::class);
    }

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }
}
