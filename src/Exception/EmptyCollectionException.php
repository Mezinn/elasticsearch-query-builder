<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Exception;

use InvalidArgumentException;

final class EmptyCollectionException extends InvalidArgumentException implements ExceptionInterface
{
    /**
     * @param string $owner such as 'A terms query on "tags"'
     * @param string $item such as "value"
     */
    public static function needsOne(string $owner, string $item): self
    {
        return new self(sprintf('%s needs at least one %s.', $owner, $item));
    }
}
