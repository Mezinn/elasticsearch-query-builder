<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Exception;

use InvalidArgumentException;

final class IncompatibleOptionsException extends InvalidArgumentException implements ExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
