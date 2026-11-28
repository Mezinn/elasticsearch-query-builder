<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Exception;

use InvalidArgumentException;

final class DuplicateKeyException extends InvalidArgumentException implements ExceptionInterface
{
    /**
     * @param string $owner such as "the multi_match query"
     */
    public static function in(string $owner, string $key): self
    {
        return new self(sprintf('"%s" is already in %s.', $key, $owner));
    }
}
