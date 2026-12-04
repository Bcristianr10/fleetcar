<?php

namespace App\Helpers;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use SplFileInfo;

class Logos
{
    private const EXTENSIONS = ['png', 'jpg', 'jpeg', 'svg', 'webp'];

    /**
     * Logos del tema indicado; si su carpeta está vacía, usa los del tema claro.
     *
     * @return array<int, array{url: string, alt: string}>
     */
    public static function for(string $theme): array
    {
        return self::read($theme) ?: self::read('light');
    }

    /**
     * @return array<int, array{url: string, alt: string}>
     */
    private static function read(string $theme): array
    {
        $directory = trim((string) config("branding.logos.{$theme}"), '/');

        if ($directory === '' || ! File::isDirectory(public_path($directory))) {
            return [];
        }

        return collect(File::files(public_path($directory)))
            ->filter(fn (SplFileInfo $file): bool => in_array(Str::lower($file->getExtension()), self::EXTENSIONS, true))
            ->sortBy(fn (SplFileInfo $file): string => $file->getFilename(), SORT_NATURAL)
            ->map(fn (SplFileInfo $file): array => [
                'url' => asset($directory.'/'.rawurlencode($file->getFilename())).'?v='.$file->getMTime(),
                'alt' => Str::of($file->getBasename('.'.$file->getExtension()))->replaceMatches('/^\d+[-_ ]*/', '')->headline()->toString(),
            ])
            ->values()
            ->all();
    }
}
