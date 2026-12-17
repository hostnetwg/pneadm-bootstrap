<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Jedna opcja wyświetlania ofert na pnedu.pl (wiersz id = 1).
 */
class TrainingOfferDisplaySetting extends Model
{
    public const SINGLETON_ID = 1;

    protected $table = 'training_offer_display_settings';

    protected $fillable = [
        'random_order',
    ];

    protected $casts = [
        'random_order' => 'boolean',
    ];

    public static function current(): self
    {
        return static::query()->firstOrCreate(
            ['id' => self::SINGLETON_ID],
            ['random_order' => false],
        );
    }
}
