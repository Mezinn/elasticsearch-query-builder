<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Exception;

use InvalidArgumentException;

final class InvalidFieldException extends InvalidArgumentException implements ExceptionInterface
{
    public static function invalidName(string $name): self
    {
        return new self(sprintf(
            'The field name "%s" is not valid: use dot-separated segments without "*", "^" and surrounding spaces.',
            $name,
        ));
    }

    public static function invalidPattern(string $pattern): self
    {
        return new self(sprintf(
            'The field pattern "%s" is not valid: use dot-separated segments without "^" and surrounding spaces.',
            $pattern,
        ));
    }
}
