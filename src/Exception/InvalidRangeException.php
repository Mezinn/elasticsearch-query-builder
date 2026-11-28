<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Exception;

use InvalidArgumentException;

final class InvalidRangeException extends InvalidArgumentException implements ExceptionInterface
{
    public static function unbounded(string $owner): self
    {
        return new self(sprintf('%s needs a lower bound, an upper bound or both.', $owner));
    }

    public static function empty(string $owner): self
    {
        return new self(sprintf('%s matches nothing: its lower bound is not below its upper bound.', $owner));
    }
}
