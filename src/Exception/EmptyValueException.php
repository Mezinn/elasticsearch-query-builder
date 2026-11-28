<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Exception;

use InvalidArgumentException;

final class EmptyValueException extends InvalidArgumentException implements ExceptionInterface
{
    public static function option(string $option): self
    {
        return new self(sprintf('The %s must not be empty.', $option));
    }
}
