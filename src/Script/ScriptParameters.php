<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Script;

use Mezinn\ElasticsearchQueryBuilder\Exception\DuplicateKeyException;
use Mezinn\ElasticsearchQueryBuilder\Exception\InvalidNameException;
use Mezinn\ElasticsearchQueryBuilder\Node;
use stdClass;

/**
 * Values a script reads as "params.name". Passing values as parameters, instead of writing them
 * into the source, lets Elasticsearch compile the script once.
 */
final readonly class ScriptParameters implements Node
{
    /** @var array<non-empty-string, int|float|string|bool|null|list<int|float|string|bool|null>> */
    private array $parameters;

    /**
     * @param array<array-key, int|float|string|bool|null|list<int|float|string|bool|null>> $parameters
     *
     * @throws InvalidNameException
     */
    public function __construct(array $parameters = [])
    {
        $named = [];

        foreach ($parameters as $name => $value) {
            if (!is_string($name) || $name === '') {
                throw InvalidNameException::scriptParameter((string) $name);
            }

            $named[$name] = $value;
        }

        $this->parameters = $named;
    }

    /**
     * @param int|float|string|bool|null|list<int|float|string|bool|null> $value
     *
     * @throws InvalidNameException
     * @throws DuplicateKeyException
     */
    public function with(string $name, int|float|string|bool|array|null $value): self
    {
        if (array_key_exists($name, $this->parameters)) {
            throw DuplicateKeyException::in('the script parameters', $name);
        }

        return new self([...$this->parameters, $name => $value]);
    }

    public function without(string $name): self
    {
        return new self(array_diff_key($this->parameters, [$name => true]));
    }

    /**
     * @return array<non-empty-string, int|float|string|bool|null|list<int|float|string|bool|null>>
     */
    public function toArray(): array
    {
        return $this->parameters;
    }

    /**
     * @return array<non-empty-string, int|float|string|bool|null|list<int|float|string|bool|null>>|stdClass
     */
    public function jsonSerialize(): array|stdClass
    {
        return $this->parameters === [] ? new stdClass() : $this->parameters;
    }
}
