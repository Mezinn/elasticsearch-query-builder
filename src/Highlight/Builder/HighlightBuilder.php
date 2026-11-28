<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Highlight\Builder;

use Mezinn\ElasticsearchQueryBuilder\Exception\DuplicateKeyException;
use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyCollectionException;
use Mezinn\ElasticsearchQueryBuilder\Exception\IncompatibleOptionsException;
use Mezinn\ElasticsearchQueryBuilder\Exception\InvalidFieldException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\FieldPattern;
use Mezinn\ElasticsearchQueryBuilder\Highlight\Highlight;
use Mezinn\ElasticsearchQueryBuilder\Highlight\HighlightEncoder;
use Mezinn\ElasticsearchQueryBuilder\Highlight\HighlighterType;
use Mezinn\ElasticsearchQueryBuilder\Highlight\HighlightField;
use Mezinn\ElasticsearchQueryBuilder\Highlight\HighlightOrder;
use Mezinn\ElasticsearchQueryBuilder\Highlight\HighlightTags;
use Mezinn\ElasticsearchQueryBuilder\NodeBuilder;
use Mezinn\ElasticsearchQueryBuilder\Query\Builder\QueryBuilder;
use Mezinn\ElasticsearchQueryBuilder\Query\Query;

/**
 * Adds the fields to highlight one by one and sets the options they share.
 */
final class HighlightBuilder implements NodeBuilder
{
    /** @var list<HighlightField> */
    private array $fields = [];

    private ?HighlighterType $type = null;

    private ?HighlightTags $tags = null;

    private ?int $fragmentSize = null;

    private ?int $numberOfFragments = null;

    private ?HighlightOrder $order = null;

    private ?HighlightEncoder $encoder = null;

    private ?bool $requireFieldMatch = null;

    private ?Query $highlightQuery = null;

    private function __construct() {}

    public static function create(): self
    {
        return new self();
    }

    /**
     * @param string $field a field or a pattern such as "*.text"
     *
     * @throws InvalidFieldException
     * @throws ValueOutOfRangeException
     */
    public function field(string $field, ?int $fragmentSize = null, ?int $numberOfFragments = null): self
    {
        return $this->highlightField(new HighlightField(new FieldPattern($field), fragmentSize: $fragmentSize, numberOfFragments: $numberOfFragments));
    }

    /**
     * Adds a field with options of its own.
     */
    public function highlightField(HighlightField $field): self
    {
        $builder = clone $this;
        $builder->fields = [...$this->fields, $field];

        return $builder;
    }

    public function type(HighlighterType $type): self
    {
        $builder = clone $this;
        $builder->type = $type;

        return $builder;
    }

    /**
     * @throws EmptyCollectionException
     * @throws IncompatibleOptionsException
     */
    public function tags(string $preTag, string $postTag): self
    {
        $builder = clone $this;
        $builder->tags = HighlightTags::pair($preTag, $postTag);

        return $builder;
    }

    public function fragmentSize(int $fragmentSize): self
    {
        $builder = clone $this;
        $builder->fragmentSize = $fragmentSize;

        return $builder;
    }

    public function numberOfFragments(int $numberOfFragments): self
    {
        $builder = clone $this;
        $builder->numberOfFragments = $numberOfFragments;

        return $builder;
    }

    public function order(HighlightOrder $order): self
    {
        $builder = clone $this;
        $builder->order = $order;

        return $builder;
    }

    public function encoder(HighlightEncoder $encoder): self
    {
        $builder = clone $this;
        $builder->encoder = $encoder;

        return $builder;
    }

    public function requireFieldMatch(bool $requireFieldMatch): self
    {
        $builder = clone $this;
        $builder->requireFieldMatch = $requireFieldMatch;

        return $builder;
    }

    public function highlightQuery(Query|QueryBuilder $query): self
    {
        $builder = clone $this;
        $builder->highlightQuery = $query instanceof QueryBuilder ? $query->build() : $query;

        return $builder;
    }

    /**
     * @throws EmptyCollectionException
     * @throws DuplicateKeyException
     * @throws ValueOutOfRangeException
     */
    public function build(): Highlight
    {
        return new Highlight(
            $this->fields,
            $this->type,
            $this->tags,
            $this->fragmentSize,
            $this->numberOfFragments,
            $this->order,
            $this->encoder,
            $this->requireFieldMatch,
            $this->highlightQuery,
        );
    }
}
