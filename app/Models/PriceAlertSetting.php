<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $increase_alert_percent
 */
class PriceAlertSetting extends Model
{
    protected $fillable = ['increase_alert_percent'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['increase_alert_percent' => 'decimal:4'];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate(['id' => 1], [
            'increase_alert_percent' => config('pos.price_increase_alert_percent', 10),
        ]);
    }
}
