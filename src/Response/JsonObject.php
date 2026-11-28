<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Response;

use Mezinn\ElasticsearchQueryBuilder\Exception\UnexpectedResponseException;

/**
 * A decoded JSON object of a response, read with the types the reader expects.
 * A value of another type fails with its JSON path, such as "hits.hits.3._id".
 *
 * @internal
 */
final readonly class JsonObject
{
    /**
     * @param array<array-key, mixed> $data
     */
    private function __construct(
        private array $data,
        private string $path,
    ) {}

    /**
     * @throws UnexpectedResponseException
     */
    public static function from(mixed $value, string $path): self
    {
        if (!is_array($value) || ($value !== [] && array_is_list($value))) {
            throw UnexpectedResponseException::type($path, 'an object', $value);
        }

        return new self($value, $path);
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->data);
    }

    /**
     * @return list<string>
     */
    public function keys(): array
    {
        return array_map(strval(...), array_keys($this->data));
    }

    /**
     * A copy without the given keys.
     *
     * @param list<string> $keys
     */
    public function without(array $keys): self
    {
        return new self(array_diff_key($this->data, array_flip($keys)), $this->path);
    }

    /**
     * @throws UnexpectedResponseException
     */
    public function int(string $key): int
    {
        $value = $this->value($key);

        return is_int($value) ? $value : throw UnexpectedResponseException::type($this->pathOf($key), 'an integer', $value);
    }

    /**
     * @throws UnexpectedResponseException
     */
    public function bool(string $key): bool
    {
        $value = $this->value($key);

        return is_bool($value) ? $value : throw UnexpectedResponseException::type($this->pathOf($key), 'a boolean', $value);
    }

    /**
     * @throws UnexpectedResponseException
     */
    public function string(string $key): string
    {
        $value = $this->value($key);

        return is_string($value) ? $value : throw UnexpectedResponseException::type($this->pathOf($key), 'a string', $value);
    }

    /**
     * A number or null; absent counts as null.
     *
     * @throws UnexpectedResponseException
     */
    public function optionalFloat(string $key): ?float
    {
        $value = $this->data[$key] ?? null;

        return match (true) {
            $value === null => null,
            is_int($value), is_float($value) => (float) $value,
            default => throw UnexpectedResponseException::type($this->pathOf($key), 'a number', $value),
        };
    }

    /**
     * A string or null; absent counts as null.
     *
     * @throws UnexpectedResponseException
     */
    public function optionalString(string $key): ?string
    {
        $value = $this->data[$key] ?? null;

        return $value === null || is_string($value) ? $value : throw UnexpectedResponseException::type($this->pathOf($key), 'a string', $value);
    }

    /**
     * @throws UnexpectedResponseException
     */
    public function scalar(string $key): int|float|string|bool
    {
        $value = $this->value($key);

        return is_scalar($value) ? $value : throw UnexpectedResponseException::type($this->pathOf($key), 'a scalar', $value);
    }

    /**
     * @throws UnexpectedResponseException
     */
    public function object(string $key): self
    {
        return self::from($this->value($key), $this->pathOf($key));
    }

    /**
     * An object, or an empty one if absent.
     *
     * @throws UnexpectedResponseException
     */
    public function optionalObject(string $key): self
    {
        return $this->has($key) ? $this->object($key) : new self([], $this->pathOf($key));
    }

    /**
     * Every value of this object as an object, by key.
     *
     * @return array<string, self>
     *
     * @throws UnexpectedResponseException
     */
    public function objects(): array
    {
        $objects = [];

        foreach ($this->keys() as $key) {
            $objects[$key] = $this->object($key);
        }

        return $objects;
    }

    /**
     * @return list<self>
     *
     * @throws UnexpectedResponseException
     */
    public function listOfObjects(string $key): array
    {
        $objects = [];

        foreach ($this->list($key) as $index => $value) {
            $objects[] = self::from($value, sprintf('%s.%d', $this->pathOf($key), $index));
        }

        return $objects;
    }

    /**
     * @return list<string>
     *
     * @throws UnexpectedResponseException
     */
    public function listOfStrings(string $key): array
    {
        $strings = [];

        foreach ($this->list($key) as $index => $value) {
            $strings[] = is_string($value) ? $value : throw UnexpectedResponseException::type(sprintf('%s.%d', $this->pathOf($key), $index), 'a string', $value);
        }

        return $strings;
    }

    /**
     * @return list<int|float|string|bool|null>
     *
     * @throws UnexpectedResponseException
     */
    public function listOfScalars(string $key): array
    {
        $scalars = [];

        foreach ($this->list($key) as $index => $value) {
            $scalars[] = $value === null || is_scalar($value) ? $value : throw UnexpectedResponseException::type(sprintf('%s.%d', $this->pathOf($key), $index), 'a scalar', $value);
        }

        return $scalars;
    }

    /**
     * Whether the value is a list rather than an object.
     *
     * @throws UnexpectedResponseException
     */
    public function isList(string $key): bool
    {
        $value = $this->value($key);

        return is_array($value) && array_is_list($value);
    }

    /**
     * @return array<array-key, mixed>
     */
    public function toArray(): array
    {
        return $this->data;
    }

    public function pathOf(string $key): string
    {
        return $this->path === '' ? $key : sprintf('%s.%s', $this->path, $key);
    }

    /**
     * @return list<mixed>
     *
     * @throws UnexpectedResponseException
     */
    private function list(string $key): array
    {
        $value = $this->value($key);

        return is_array($value) && array_is_list($value) ? $value : throw UnexpectedResponseException::type($this->pathOf($key), 'a list', $value);
    }

    /**
     * @throws UnexpectedResponseException
     */
    private function value(string $key): mixed
    {
        return array_key_exists($key, $this->data) ? $this->data[$key] : throw UnexpectedResponseException::missing($this->pathOf($key));
    }
}
