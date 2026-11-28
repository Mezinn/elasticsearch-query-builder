<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder;

use Mezinn\ElasticsearchQueryBuilder\Exception\InvalidFieldException;

/**
 * A field name that may contain "*" wildcards, such as "title.*" or "*_name".
 */
final readonly class FieldPattern
{
    /** @var non-empty-string */
    public string $pattern;

    /**
     * @throws InvalidFieldException
     */
    public function __construct(string $pattern)
    {
        if (!self::isValid($pattern)) {
            throw InvalidFieldException::invalidPattern($pattern);
        }

        $this->pattern = $pattern;
    }

    public static function fromField(Field $field): self
    {
        return new self($field->name);
    }

    /**
     * @phpstan-assert-if-true non-empty-string $pattern
     */
    private static function isValid(string $pattern): bool
    {
        return $pattern !== ''
            && $pattern === trim($pattern)
            && !str_contains($pattern, '^')
            && !in_array('', explode('.', $pattern), true);
    }
}
