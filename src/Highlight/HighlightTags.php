<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Highlight;

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyCollectionException;
use Mezinn\ElasticsearchQueryBuilder\Exception\IncompatibleOptionsException;

/**
 * The tags around highlighted terms, "<em>" and "</em>" by default. With several pairs,
 * the fast vector highlighter gives each term of the query its own pair.
 */
final readonly class HighlightTags
{
    /** @var non-empty-list<string> */
    public array $preTags;

    /** @var non-empty-list<string> */
    public array $postTags;

    /**
     * @param list<string> $preTags
     * @param list<string> $postTags
     *
     * @throws EmptyCollectionException
     * @throws IncompatibleOptionsException
     */
    public function __construct(array $preTags, array $postTags)
    {
        if ($preTags === [] || $postTags === []) {
            throw EmptyCollectionException::needsOne('Highlight tags', 'pre tag and post tag');
        }

        if (count($preTags) !== count($postTags)) {
            throw IncompatibleOptionsException::because('Highlight tags come in pairs: give as many post tags as pre tags.');
        }

        $this->preTags = $preTags;
        $this->postTags = $postTags;
    }

    public static function pair(string $preTag, string $postTag): self
    {
        return new self([$preTag], [$postTag]);
    }
}
