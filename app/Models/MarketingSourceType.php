<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MarketingSourceType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'utm_source',
        'default_utm_medium',
        'default_utm_content',
        'description',
        'color',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Scope - tylko aktywne typy źródeł
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope - sortowanie według kolejności
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * Relacja do kampanii marketingowych
     */
    public function marketingCampaigns()
    {
        return $this->hasMany(MarketingCampaign::class, 'source_type_id');
    }

    /**
     * Relacja do zamówień formularza przez kampanie marketingowe
     * MarketingSourceType -> MarketingCampaign -> FormOrder
     */
    public function formOrders()
    {
        return $this->hasManyThrough(
            FormOrder::class,
            MarketingCampaign::class,
            'source_type_id', // Foreign key na MarketingCampaign
            'fb_source',      // Foreign key na FormOrder
            'id',             // Local key na MarketingSourceType
            'campaign_code'   // Local key na MarketingCampaign
        );
    }

    /**
     * Accessor - kolor z fallback
     */
    public function getColorAttribute($value)
    {
        return $value ?: '#6c757d';
    }

    /**
     * Mutator - slug z name
     */
    public function setNameAttribute($value)
    {
        $this->attributes['name'] = $value;
        if (empty($this->attributes['slug'])) {
            $this->attributes['slug'] = \Str::slug($value);
        }
    }

    /**
     * Krótka etykieta na początek nazwy kampanii (przycisk „Zaproponuj”).
     * Maile z różnych skrzynek schodzą do „E-mail”; reszta bierze nazwę typu bez dopisku w nawiasie.
     * Pierwsza litera etykiety jest zawsze wielka.
     */
    public function suggestedNamePrefix(): string
    {
        $name = trim((string) $this->name);
        $slug = mb_strtolower((string) $this->slug);
        $source = mb_strtolower((string) ($this->utm_source ?? ''));
        $medium = mb_strtolower((string) ($this->default_utm_medium ?? ''));

        $isEmail = $medium === 'email'
            || $source === 'newsletter'
            || str_contains($slug, 'email')
            || str_contains($name, '@')
            || preg_match('/e-?mail/iu', $name) === 1;

        if ($isEmail) {
            return 'E-mail';
        }

        $short = preg_split('/\s*[(\x{2014}\x{2013}]|\s+-\s+/u', $name, 2)[0] ?? $name;
        $short = trim((string) $short);

        $prefix = match (mb_strtolower($short)) {
            'facebook' => 'Facebook',
            'tiktok' => 'TikTok',
            'youtube' => 'YouTube',
            default => $short,
        };

        if ($prefix === '') {
            return '';
        }

        return mb_strtoupper(mb_substr($prefix, 0, 1)).mb_substr($prefix, 1);
    }
}
