<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A weekly report that went out by e-mail: the week, how many addresses got
 * it and the text as sent. The addresses themselves aren't stored.
 *
 * @property string $week
 * @property int $recipients
 * @property int $open_count
 * @property string $body
 * @property \Illuminate\Support\Carbon $sent_at
 */
class SentWeeklyReport extends Model
{
    protected $table = 'weekly_reports';

    protected $fillable = ['week', 'recipients', 'open_count', 'body', 'sent_at'];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime', 'recipients' => 'integer', 'open_count' => 'integer'];
    }
}
