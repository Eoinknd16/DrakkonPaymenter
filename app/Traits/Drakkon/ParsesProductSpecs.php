<?php

namespace App\Traits\Drakkon;

trait ParsesProductSpecs
{
    /**
     * Turns a product's rich-text description into structured "Label: Value"
     * spec rows. Shared by every Drakkon controller that needs this so the
     * parsing logic only lives in one place.
     */
    private function parseSpecs(?string $rawDescription): array
    {
        if (! $rawDescription) {
            return [];
        }

        $normalized = preg_replace('/<br\s*\/?>|<\/p>|<\/div>|<\/li>/i', "\n", $rawDescription);
        $plainText = trim(strip_tags($normalized));

        $specs = [];
        $lines = preg_split('/\r\n|\r|\n/', $plainText);

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line !== '' && str_contains($line, ':')) {
                [$key, $value] = explode(':', $line, 2);
                $specs[] = ['key' => trim($key), 'value' => trim($value)];
            }
        }

        return $specs;
    }
}
