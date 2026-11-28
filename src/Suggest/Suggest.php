<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Suggest;

use Mezinn\ElasticsearchQueryBuilder\Exception\DuplicateKeyException;
use Mezinn\ElasticsearchQueryBuilder\Exception\InvalidNameException;
use Mezinn\ElasticsearchQueryBuilder\Node;
use stdClass;

/**
 * Suggesters by name: the value of "suggest" in a search request.
 */
final readonly class Suggest implements Node
{
    /** @var array<non-empty-string, Suggester> */
    private array $suggesters;

    /**
     * @param array<array-key, Suggester> $suggesters
     *
     * @throws InvalidNameException
     */
    public function __construct(array $suggesters = [])
    {
        $named = [];

        foreach ($suggesters as $name => $suggester) {
            if (!is_string($name) || $name === '') {
                throw InvalidNameException::suggester((string) $name);
            }

            $named[$name] = $suggester;
        }

        $this->suggesters = $named;
    }

    /**
     * @throws InvalidNameException
     * @throws DuplicateKeyException
     */
    public function with(string $name, Suggester $suggester): self
    {
        if (array_key_exists($name, $this->suggesters)) {
            throw DuplicateKeyException::in('the suggesters', $name);
        }

        return new self([...$this->suggesters, $name => $suggester]);
    }

    public function without(string $name): self
    {
        return new self(array_diff_key($this->suggesters, [$name => true]));
    }

    /**
     * @return array<non-empty-string, array<string, mixed>>
     */
    public function toArray(): array
    {
        return array_map(static fn(Suggester $suggester): array => $suggester->toArray(), $this->suggesters);
    }

    /**
     * @return array<non-empty-string, array<string, mixed>>|stdClass
     */
    public function jsonSerialize(): array|stdClass
    {
        return $this->suggesters === [] ? new stdClass() : $this->toArray();
    }
}
