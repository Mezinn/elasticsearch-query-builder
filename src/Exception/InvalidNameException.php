<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Exception;

use InvalidArgumentException;

final class InvalidNameException extends InvalidArgumentException implements ExceptionInterface
{
    public static function query(string $name): self
    {
        return new self(sprintf('The query name "%s" is not valid: it must not be empty or start or end with a space.', $name));
    }
}
