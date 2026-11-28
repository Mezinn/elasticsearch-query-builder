<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Tests\Integration;

use Mezinn\ElasticsearchQueryBuilder\Response\Hit;
use Mezinn\ElasticsearchQueryBuilder\Response\SearchResponse;
use Mezinn\ElasticsearchQueryBuilder\Search\SearchRequest;

/**
 * A small product catalogue in a real index, with the field types the DSL covers.
 */
final readonly class Catalogue
{
    public const string INDEX = 'query-builder-products';

    private function __construct(
        private Elasticsearch $elasticsearch,
    ) {}

    /**
     * Indexes the catalogue anew, so that every test file starts from the same documents.
     */
    public static function index(): self
    {
        $catalogue = new self(Elasticsearch::fromEnvironment());
        $catalogue->elasticsearch->recreateIndex(self::INDEX, self::mappings(), self::products());

        return $catalogue;
    }

    public function search(SearchRequest $request): SearchResponse
    {
        return $this->elasticsearch->search(self::INDEX, $request);
    }

    /**
     * @return array<array-key, mixed>
     */
    public function searchRaw(SearchRequest $request): array
    {
        return $this->elasticsearch->searchRaw(self::INDEX, $request);
    }

    /**
     * @return list<string>
     */
    public function ids(SearchRequest $request): array
    {
        return array_map(static fn(Hit $hit): string => $hit->id, $this->search($request)->hits->hits);
    }

    /**
     * @return array<string, mixed>
     */
    private static function mappings(): array
    {
        return ['properties' => [
            'id' => ['type' => 'keyword'],
            'title' => ['type' => 'text', 'analyzer' => 'english', 'fields' => ['raw' => ['type' => 'keyword']]],
            'brand' => ['type' => 'keyword'],
            'category' => ['type' => 'keyword'],
            'tags' => ['type' => 'keyword'],
            'sku' => ['type' => 'keyword'],
            'price' => ['type' => 'double'],
            'rating' => ['type' => 'float'],
            'popularity' => ['type' => 'integer'],
            'discount' => ['type' => 'integer'],
            'in_stock' => ['type' => 'boolean'],
            'created_at' => ['type' => 'date'],
            'suggest' => ['type' => 'completion'],
            'variants' => ['type' => 'nested', 'properties' => [
                'color' => ['type' => 'keyword'],
                'size' => ['type' => 'keyword'],
                'price' => ['type' => 'double'],
            ]],
        ]];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function products(): array
    {
        $product = static fn(string $id, string $title, string $brand, string $category, array $tags, float $price, ?float $rating, int $popularity, bool $inStock, string $createdAt, array $variants, ?int $discount = null): array => array_filter([
            'id' => $id,
            'title' => $title,
            'brand' => $brand,
            'category' => $category,
            'tags' => $tags,
            'sku' => mb_strtoupper(mb_substr($brand, 0, 2)) . '-' . mb_substr($id, 2),
            'price' => $price,
            'rating' => $rating,
            'popularity' => $popularity,
            'discount' => $discount,
            'in_stock' => $inStock,
            'created_at' => $createdAt,
            'suggest' => [$title],
            'variants' => array_map(static fn(array $variant): array => ['color' => $variant[0], 'size' => $variant[1], 'price' => $variant[2]], $variants),
        ], static fn(mixed $value): bool => $value !== null);

        return [
            $product('p-1', 'Trail running shoes', 'acme', 'shoes', ['sale', 'trail'], 89.9, 4.5, 120, true, '2026-01-15', [['red', '42', 89.9], ['red', '43', 89.9], ['blue', '42', 79.9]], 10),
            $product('p-2', 'Road running shoes', 'acme', 'shoes', ['new'], 119.0, 4.8, 300, true, '2026-03-02', [['blue', '42', 119.0], ['black', '44', 119.0]]),
            $product('p-3', 'Waterproof hiking boots', 'globex', 'boots', ['trail'], 149.5, 4.2, 80, true, '2025-11-20', [['brown', '43', 149.5], ['black', '44', 159.5]]),
            $product('p-4', 'Leather city boots', 'globex', 'boots', ['sale'], 129.0, 3.9, 40, false, '2025-12-05', [['black', '42', 129.0]], 20),
            $product('p-5', 'Running socks', 'initech', 'accessories', ['sale', 'new'], 9.99, 4.0, 500, true, '2026-02-10', [['white', 'M', 9.99]]),
            $product('p-6', 'Trail running jacket', 'initech', 'apparel', ['trail'], 199.0, 4.6, 60, true, '2026-02-28', [['red', 'M', 199.0], ['red', 'L', 199.0]]),
            $product('p-7', 'Kids running shoes', 'acme', 'shoes', [], 49.0, null, 90, true, '2026-01-30', [['red', '32', 49.0]]),
            $product('p-8', 'Discontinued sandals', 'globex', 'shoes', ['sale'], 29.0, 2.5, 5, false, '2024-07-01', []),
        ];
    }
}
