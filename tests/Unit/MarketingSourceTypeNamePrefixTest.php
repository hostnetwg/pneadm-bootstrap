<?php

namespace Tests\Unit;

use App\Models\MarketingSourceType;
use PHPUnit\Framework\TestCase;

class MarketingSourceTypeNamePrefixTest extends TestCase
{
    public function test_facebook_prefix_is_facebook(): void
    {
        $type = $this->type('Facebook', 'facebook', 'facebook', 'paid');

        $this->assertSame('Facebook', $type->suggestedNamePrefix());
    }

    public function test_email_types_collapse_to_e_mail(): void
    {
        $mailbox = $this->type(
            'Email (kontakt@nowoczesna-edukacja.pl)',
            '900',
            'newsletter',
            'email',
        );
        $newsletter = $this->type(
            'szkolenia@news.pnedu.pl',
            'szkolenia@news.pnedu.pl',
            'newsletter',
            'email',
        );

        $this->assertSame('E-mail', $mailbox->suggestedNamePrefix());
        $this->assertSame('E-mail', $newsletter->suggestedNamePrefix());
    }

    public function test_other_types_keep_a_short_name(): void
    {
        $this->assertSame('Website', $this->type('Website', 'website', 'pnedu', 'banner')->suggestedNamePrefix());
        $this->assertSame('Remarketing', $this->type('Remarketing', 'remarketing', 'facebook', 'paid')->suggestedNamePrefix());
        $this->assertSame('Organic', $this->type('Organic', 'organic', 'facebook', 'social')->suggestedNamePrefix());
        $this->assertSame('TikTok', $this->type('tiktok', 'tiktok', 'tiktok', 'paid')->suggestedNamePrefix());
        $this->assertSame(
            'YouTube',
            $this->type('YouTube — opisy i wydarzenia', 'youtube', 'youtube', 'social')->suggestedNamePrefix(),
        );
        $this->assertSame(
            'Google ads',
            $this->type('google ads', 'google-ads', 'google', 'cpc')->suggestedNamePrefix(),
        );
    }

    private function type(string $name, string $slug, string $utmSource, string $medium): MarketingSourceType
    {
        $type = new MarketingSourceType;
        $type->setRawAttributes([
            'name' => $name,
            'slug' => $slug,
            'utm_source' => $utmSource,
            'default_utm_medium' => $medium,
        ]);

        return $type;
    }
}
