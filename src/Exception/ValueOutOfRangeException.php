<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Exception;

use InvalidArgumentException;

final class ValueOutOfRangeException extends InvalidArgumentException implements ExceptionInterface
{
    public static function negative(string $option, int|float $value): self
    {
        return new self(sprintf('The %s must not be negative, got %s.', $option, $value));
    }

    public static function notPositive(string $option, int|float $value): self
    {
        return new self(sprintf('The %s must be positive, got %s.', $option, $value));
    }

    public static function notGreaterThan(string $option, int|float $value, int|float $limit): self
    {
        return new self(sprintf('The %s must be greater than %s, got %s.', $option, $limit, $value));
    }

    public static function notBetween(string $option, int|float $value, int|float $minimum, int|float $maximum): self
    {
        return new self(sprintf('The %s must be between %s and %s, got %s.', $option, $minimum, $maximum, $value));
    }

    public static function notFinite(string $option): self
    {
        return new self(sprintf('The %s must be a finite number.', $option));
    }
}
