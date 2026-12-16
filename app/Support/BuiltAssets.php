<?php

namespace App\Support;

/**
 * CSS i JS z public/build (commitowane, jak na produkcji bez npm).
 * Nie czyta public/hot, więc panel nie wymaga `sail npm run dev` ani `sail npm run build`.
 */
class BuiltAssets
{
    /**
     * @param  list<string>  $entries  Klucze z public/build/manifest.json
     */
    public static function tags(array $entries): string
    {
        $manifest = self::manifest();
        if ($manifest === null) {
            return '';
        }

        $html = '';
        foreach ($entries as $entry) {
            $item = $manifest[$entry] ?? null;
            if (! is_array($item) || ! is_string($item['file'] ?? null) || $item['file'] === '') {
                continue;
            }

            foreach ($item['css'] ?? [] as $css) {
                if (is_string($css) && $css !== '') {
                    $html .= '<link rel="stylesheet" href="'.e(asset('build/'.$css)).'">';
                }
            }

            $url = e(asset('build/'.$item['file']));
            if (str_ends_with($item['file'], '.css')) {
                $html .= '<link rel="stylesheet" href="'.$url.'">';
            } else {
                $html .= '<script type="module" src="'.$url.'"></script>';
            }
        }

        return $html;
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function manifest(): ?array
    {
        $path = public_path('build/manifest.json');
        if (! is_file($path)) {
            return null;
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : null;
    }
}
