<?php

namespace App\Models;

use App\Services\Spk\SawCalculatorService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SpkSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }

    /**
     * @return array{net_30: float, net_14: float}
     */
    public static function getTopThresholds(): array
    {
        $defaults = SawCalculatorService::DEFAULT_THRESHOLDS;

        try {
            if (! Schema::hasTable('spk_settings')) {
                return $defaults;
            }

            $setting = static::where('key', 'top_thresholds')->first();
            if (! $setting || ! is_array($setting->value)) {
                return $defaults;
            }

            return app(SawCalculatorService::class)->validateThresholds($setting->value);
        } catch (Throwable) {
            return $defaults;
        }
    }

    /**
     * @return array{net_30: float, net_14: float}
     */
    public static function setTopThresholds(float $net30, float $net14): array
    {
        $validated = app(SawCalculatorService::class)->validateThresholds([
            'net_30' => $net30,
            'net_14' => $net14,
        ]);

        static::updateOrCreate(
            ['key' => 'top_thresholds'],
            ['value' => $validated]
        );

        return $validated;
    }
}
