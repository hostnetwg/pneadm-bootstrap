<?php

namespace Tests\Unit;

use App\Support\BuiltAssets;
use Tests\TestCase;

class BuiltAssetsTest extends TestCase
{
    public function test_tags_come_from_committed_build_even_when_vite_hot_file_exists(): void
    {
        $hot = public_path('hot');
        $existed = is_file($hot);
        $previous = $existed ? (string) file_get_contents($hot) : null;
        file_put_contents($hot, "http://localhost:5173\n");

        try {
            $html = BuiltAssets::tags(['resources/css/app.css', 'resources/js/app.js']);
        } finally {
            if ($existed) {
                file_put_contents($hot, (string) $previous);
            } else {
                @unlink($hot);
            }
        }

        $this->assertStringContainsString('/build/assets/app-', $html);
        $this->assertStringContainsString('rel="stylesheet"', $html);
        $this->assertStringContainsString('<script type="module"', $html);
        $this->assertStringNotContainsString('localhost:5173', $html);
    }
}
