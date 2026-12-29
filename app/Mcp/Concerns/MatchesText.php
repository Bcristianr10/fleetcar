<?php

namespace App\Mcp\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

trait MatchesText
{
    /**
     * Ids de los registros cuyas columnas contienen todas las palabras, sin importar mayúsculas, tildes ni plural.
     *
     * @param  class-string<Model>  $model
     * @param  array<int, string>  $columns
     * @return array<int, int>|null Null si no hay búsqueda.
     */
    protected function matchingIds(string $model, array $columns, ?string $search): ?array
    {
        $terms = collect(preg_split('/\s+/', $this->normalize((string) $search), -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn (string $word): string => mb_strlen($word) > 3 ? rtrim($word, 's') : $word);

        if ($terms->isEmpty()) {
            return null;
        }

        return $model::query()->get(['id', ...$columns])
            ->filter(fn (Model $record): bool => $terms->every(fn (string $term): bool => str_contains($this->normalize(implode(' ', $record->only($columns))), $term)))
            ->pluck('id')->all();
    }

    protected function normalize(string $text): string
    {
        return (string) Str::of($text)->lower()->ascii();
    }
}
