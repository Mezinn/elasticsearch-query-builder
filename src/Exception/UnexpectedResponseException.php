<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Exception;

use UnexpectedValueException;

final class UnexpectedResponseException extends UnexpectedValueException implements ExceptionInterface
{
    public static function missing(string $path): self
    {
        return new self(sprintf('The response has no "%s".', $path));
    }

    public static function type(string $path, string $expected, mixed $actual): self
    {
        return new self(sprintf('Expected %s at "%s", got %s.', $expected, $path, get_debug_type($actual)));
    }
}
