<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder;

use Mezinn\ElasticsearchQueryBuilder\Exception\InvalidFieldException;

/**
 * The name of one concrete field, such as "title" or "variants.color".
 *
 * Wildcards and the "^" boost notation belong to FieldPattern and BoostedField.
 */
final readonly class Field
{
    /** @var non-empty-string */
    public string $name;

    /**
     * @throws InvalidFieldException
     */
    public function __construct(string $name)
    {
        if (!self::isValid($name)) {
            throw InvalidFieldException::invalidName($name);
        }

        $this->name = $name;
    }

    /**
     * @phpstan-assert-if-true non-empty-string $name
     */
    private static function isValid(string $name): bool
    {
        return $name !== ''
            && $name === trim($name)
            && strpbrk($name, '*^') === false
            && !in_array('', explode('.', $name), true);
    }
}
