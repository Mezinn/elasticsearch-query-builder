<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Tests\Integration;

use Mezinn\ElasticsearchQueryBuilder\Response\SearchResponse;
use Mezinn\ElasticsearchQueryBuilder\Search\SearchRequest;
use RuntimeException;

/**
 * Just enough of an Elasticsearch client for the tests, on top of ext-curl, so the library is
 * tested with the request bodies it renders and nothing in between.
 */
final readonly class Elasticsearch
{
    private function __construct(
        private string $url,
    ) {}

    public static function fromEnvironment(): self
    {
        $url = getenv('ELASTICSEARCH_URL');

        if (!is_string($url) || $url === '') {
            throw new RuntimeException('Set ELASTICSEARCH_URL, for example to http://localhost:9200, to run the integration tests.');
        }

        return new self(rtrim($url, '/'));
    }

    /**
     * @param array<string, mixed> $mappings
     * @param list<array<string, mixed>> $documents indexed with their "id" as the document id
     */
    public function recreateIndex(string $index, array $mappings, array $documents): void
    {
        $this->request('DELETE', sprintf('/%s?ignore_unavailable=true', $index));
        $this->request('PUT', '/' . $index, json_encode(['mappings' => $mappings], JSON_THROW_ON_ERROR));

        $bulk = '';

        foreach ($documents as $document) {
            $bulk .= json_encode(['index' => ['_index' => $index, '_id' => $document['id']]], JSON_THROW_ON_ERROR) . "\n";
            $bulk .= json_encode($document, JSON_THROW_ON_ERROR) . "\n";
        }

        $response = $this->request('POST', '/_bulk?refresh=true', $bulk, 'application/x-ndjson');

        if (($response['errors'] ?? true) !== false) {
            throw new RuntimeException('Indexing the test documents failed: ' . json_encode($response, JSON_THROW_ON_ERROR));
        }
    }

    public function search(string $index, SearchRequest $request): SearchResponse
    {
        return SearchResponse::fromArray($this->searchRaw($index, $request));
    }

    /**
     * @return array<array-key, mixed>
     */
    public function searchRaw(string $index, SearchRequest $request): array
    {
        return $this->request('POST', sprintf('/%s/_search', $index), json_encode($request, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));
    }

    /**
     * @return array<array-key, mixed>
     */
    private function request(string $method, string $path, ?string $body = null, string $contentType = 'application/json'): array
    {
        $curl = curl_init($this->url . $path);

        curl_setopt_array($curl, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: ' . $contentType],
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_TIMEOUT => 30,
        ]);

        $response = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);

        if (!is_string($response)) {
            throw new RuntimeException(sprintf('%s %s failed: %s', $method, $path, curl_error($curl)));
        }

        $decoded = json_decode($response, true, 512, JSON_THROW_ON_ERROR);

        if (!is_array($decoded) || $status >= 400) {
            throw new RuntimeException(sprintf("%s %s returned %d:\n%s\n\nRequest:\n%s", $method, $path, $status, $response, $body ?? ''));
        }

        return $decoded;
    }
}
