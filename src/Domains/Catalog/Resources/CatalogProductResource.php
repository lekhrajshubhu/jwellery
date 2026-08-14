<?php

namespace Systha\Jwellery\Domains\Catalog\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CatalogProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $inventories = $this->inventories ?? collect();
        $variants = $this->variants ?? collect();
        $categoryName = data_get($this, 'category.category.category_name');
        $productCode = strtoupper((string) ($this->code ?? $this->sku ?? $this->slug ?? $this->id));
        $basePrice = $this->resolveBasePrice($inventories);
        $thumb = $this->resolveThumb();

        return [
            'id' => (string) $this->id,
            'name' => $this->name,
            'code' => $productCode,
            'sku' => $productCode,
            'description' => $this->short_desc ?? $this->description ?? '',
            'category' => $categoryName ?? 'Uncategorized',
            'thumb' => $thumb,
            'ringStyles' => $this->resolveRingStyles($productCode, $variants),
            'printCounts' => $this->resolvePrintCounts($variants),
            'basePrice' => $basePrice,
            'sizes' => $this->resolveSizes($variants),
            'metals' => $this->resolveMetals($variants, $inventories, $basePrice),
            'requiresFingerprint' => $this->requiresFingerprint($variants, $inventories),
            'badge' => $this->resolveBadge($productCode, $inventories),
        ];
    }

    private function resolveThumb(): string
    {
        $file = $this->thumbnail;

        if ($file) {
            return $file->url ?? $this->fileUrl($file->file_name ?? null);
        }

        return $this->fileUrl(null);
    }

    private function resolveBasePrice($inventories): float
    {
        $prices = collect($inventories)
            ->map(function ($inventory) {
                return $this->inventoryPrice($inventory);
            })
            ->filter(function ($price) {
                return $price !== null;
            })
            ->values();

        if ($prices->isNotEmpty()) {
            return (float) $prices->min();
        }

        return 0.0;
    }

    private function resolveSizes($variants): array
    {
        $sizes = collect($variants)
            ->where('type', 'size')
            ->map(function ($variant) {
                return trim((string) ($variant->name ?? ''));
            })
            ->filter()
            ->unique()
            ->values()
            ->all();

        return array_values($sizes);
    }

    private function resolveRingStyles(string $productCode, $variants): ?array
    {
        if ($productCode !== 'RI') {
            return null;
        }

        $styles = collect($variants)
            ->where('type', 'title')
            ->map(function ($variant) {
                return trim((string) ($variant->name ?? ''));
            })
            ->filter()
            ->unique()
            ->values()
            ->all();

        return $styles ?: null;
    }

    private function resolvePrintCounts($variants): ?array
    {
        $prints = collect($variants)
            ->where('type', 'prints')
            ->map(function ($variant) {
                return is_numeric($variant->name ?? null) ? (int) $variant->name : null;
            })
            ->filter(function ($value) {
                return $value !== null;
            })
            ->unique()
            ->values()
            ->all();

        return $prints ?: null;
    }

    private function resolveMetals($variants, $inventories, float $basePrice): array
    {
        $metalVariants = collect($variants)
            ->where('type', 'metal')
            ->values();

        if ($metalVariants->isEmpty()) {
            $metalVariants = collect($inventories)
                ->map(function ($inventory) {
                    $metal = data_get($this->inventoryVariants($inventory), 'metal');

                    if (!$metal) {
                        return null;
                    }

                    return (object) [
                        'name' => $metal,
                        'value1' => $metal,
                    ];
                })
                ->filter()
                ->unique(function ($variant) {
                    return $variant->value1;
                })
                ->values();
        }

        $inventoryByMetal = collect($inventories)
            ->groupBy(function ($inventory) {
                return data_get($this->inventoryVariants($inventory), 'metal');
            });

        return $metalVariants->map(function ($variant) use ($inventoryByMetal, $basePrice) {
            $value = (string) ($variant->value1 ?? '');
            $name = trim((string) ($variant->name ?? $value));
            $matchingInventories = $inventoryByMetal->get($value, collect());
            $metalPrice = $matchingInventories->map(function ($inventory) {
                return $this->inventoryPrice($inventory);
            })->filter()->min();

            if ($metalPrice === null) {
                $metalPrice = $basePrice;
            }

            return [
                'name' => $name,
                'value' => $value,
                'priceDelta' => round(((float) $metalPrice) - $basePrice, 2),
            ];
        })->values()->all();
    }

    private function requiresFingerprint($variants, $inventories): bool
    {
        if (collect($inventories)->contains(function ($inventory) {
            return (bool) data_get($inventory, 'has_prints')
                || (bool) data_get($inventory, 'lines_with_fingerprint')
                || (bool) data_get($inventory, 'pendant')
                || (bool) data_get($inventory, 'is_ring')
                || (bool) data_get($inventory, 'is_bail')
                || (bool) data_get($inventory, 'requires_bail');
        })) {
            return true;
        }

        return collect($variants)->contains(function ($variant) {
            return in_array($variant->type ?? null, ['prints', 'title', 'size'], true);
        });
    }

    private function resolveBadge(string $productCode, $inventories): ?string
    {
        if ($productCode === 'RI' && collect($inventories)->contains(fn ($inventory) => (bool) data_get($inventory, 'is_ring'))) {
            return 'Favorite';
        }

        return null;
    }

    private function inventoryPrice($inventory): ?float
    {
        $price = data_get($inventory, 'selling_price');

        if ($price === null) {
            $price = data_get($inventory, 'retail_price');
        }

        if ($price === null) {
            $price = data_get($inventory, 'amount');
        }

        return $price === null ? null : (float) $price;
    }

    private function inventoryVariants($inventory): array
    {
        $variants = data_get($inventory, 'variants');

        if (is_array($variants)) {
            return $variants;
        }

        if (is_object($variants)) {
            return (array) $variants;
        }

        if (is_string($variants) && $variants !== '') {
            $decoded = json_decode($variants, true);

            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }

    private function fileUrl(?string $fileName): string
    {
        return route('img.noimage');
    }
}
