<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\IngredientAlias;

class IngredientCatalog
{
    public function normalize(string $name): string
    {
        $normalized = mb_strtolower(trim($name), 'UTF-8');
        $normalized = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $normalized) ?? '';
        $normalized = str_replace(['أ', 'إ', 'آ', 'ى', 'ة'], ['ا', 'ا', 'ا', 'ي', 'ه'], $normalized);
        $normalized = preg_replace('/[^\p{Arabic}a-z0-9\s]/iu', ' ', $normalized) ?? '';

        return trim(preg_replace('/\s+/u', ' ', $normalized) ?? '');
    }

    public function findExisting(string $name): ?Ingredient
    {
        $normalized = $this->normalize($name);

        $alias = IngredientAlias::query()
            ->with('ingredient')
            ->where('normalized_alias', $normalized)
            ->first();

        return $alias?->ingredient
            ?? Ingredient::query()->where('normalized_name', $normalized)->first();
    }

    public function resolveOrCreate(string $name): Ingredient
    {
        $existing = $this->findExisting($name);

        if ($existing) {
            return $existing;
        }

        $normalized = $this->normalize($name);

        return Ingredient::query()->firstOrCreate(
            ['normalized_name' => $normalized],
            ['name' => trim($name)]
        );
    }

    public function normalizedKey(string $name): string
    {
        return $this->findExisting($name)?->normalized_name
            ?? $this->normalize($name);
    }
}
