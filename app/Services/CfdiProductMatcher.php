<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class CfdiProductMatcher
{
    /**
     * @param  array<string, mixed>  $concept
     * @param  Collection<int, Product>  $products
     */
    public function match(array $concept, Collection $products): ?Product
    {
        $identification = $this->normalize((string) ($concept['product_identification'] ?? ''));
        $description = $this->normalize((string) ($concept['description'] ?? ''));
        $satProductCode = $this->normalize((string) ($concept['sat_product_code'] ?? ''));

        // Priority 1: exact NoIdentificacion against SKU or barcode.
        if ($identification !== '') {
            $match = $products->first(fn (Product $product): bool => $this->normalize((string) $product->sku) === $identification
                || $this->normalize((string) $product->barcode) === $identification,
            );

            if ($match) {
                return $match;
            }
        }

        // Priority 2: exact barcode match when available in the catalog.
        if ($identification !== '') {
            $match = $products->first(fn (Product $product): bool => $this->normalize((string) $product->barcode) === $identification,
            );

            if ($match) {
                return $match;
            }
        }

        // Priority 3: SAT product key as auxiliary reference.
        if ($satProductCode !== '') {
            $match = $products->first(fn (Product $product): bool => $this->normalize((string) $product->sat_product_code) === $satProductCode,
            );

            if ($match) {
                return $match;
            }
        }

        // Priority 4: exact normalized description only; never fuzzy auto-link.
        if ($description !== '') {
            return $products->first(fn (Product $product): bool => $this->normalize($product->name) === $description,
            );
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $concept
     * @param  Collection<int, Product>  $products
     * @return array<int, array{id: int, name: string, sku: string|null, score: float}>
     */
    public function suggestions(array $concept, Collection $products): array
    {
        $needle = $this->normalize((string) ($concept['description'] ?? ''));

        if ($needle === '') {
            return [];
        }

        return $products
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'score' => $this->score($needle, $this->normalize($product->name)),
            ])
            ->filter(fn (array $suggestion): bool => $suggestion['score'] >= 0.3)
            ->sortByDesc('score')
            ->take(5)
            ->values()
            ->all();
    }

    public function normalize(string $value): string
    {
        return trim(preg_replace('/\s+/', ' ', Str::lower(Str::ascii($value))) ?? $value);
    }

    private function score(string $needle, string $haystack): float
    {
        if ($needle === $haystack) {
            return 1.0;
        }

        if (str_contains($haystack, $needle) || str_contains($needle, $haystack)) {
            return 0.7;
        }

        $needleTokens = array_filter(explode(' ', $needle));
        $haystackTokens = array_filter(explode(' ', $haystack));
        $common = count(array_intersect($needleTokens, $haystackTokens));

        return $common === 0 ? 0.0 : $common / max(count($needleTokens), count($haystackTokens));
    }
}
