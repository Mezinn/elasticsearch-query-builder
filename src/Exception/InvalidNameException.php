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

    public static function scriptParameter(string $name): self
    {
        return new self(sprintf('The script parameter name "%s" is not valid: it must be a non-empty string.', $name));
    }

    public static function aggregation(string $name): self
    {
        return new self(sprintf('The aggregation name "%s" is not valid: it must not be empty or contain "[", "]" or ">".', $name));
    }

    public static function bucket(string $key): self
    {
        return new self(sprintf('The bucket key "%s" is not valid: it must be a non-empty string.', $key));
    }

    public static function suggester(string $name): self
    {
        return new self(sprintf('The suggester name "%s" is not valid: it must be a non-empty string.', $name));
    }
}
