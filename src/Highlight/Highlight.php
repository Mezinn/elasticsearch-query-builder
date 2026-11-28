<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Highlight;

use Mezinn\ElasticsearchQueryBuilder\Exception\DuplicateKeyException;
use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyCollectionException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Node;
use Mezinn\ElasticsearchQueryBuilder\Query\Query;

/**
 * Fragments of the fields with the matching terms marked. The options apply to every field
 * that does not set its own.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/highlighting.html
 */
final readonly class Highlight implements Node
{
    /** @var non-empty-list<HighlightField> */
    private array $fields;

    /**
     * @param list<HighlightField> $fields
     * @param ?int $fragmentSize the length of a fragment in characters
     * @param ?int $numberOfFragments 0 highlights whole fields instead of fragments
     * @param ?Query $highlightQuery highlights the terms of this query instead of the search query
     *
     * @throws EmptyCollectionException
     * @throws DuplicateKeyException
     * @throws ValueOutOfRangeException
     */
    public function __construct(
        array $fields,
        private ?HighlighterType $type = null,
        private ?HighlightTags $tags = null,
        private ?int $fragmentSize = null,
        private ?int $numberOfFragments = null,
        private ?HighlightOrder $order = null,
        private ?HighlightEncoder $encoder = null,
        private ?bool $requireFieldMatch = null,
        private ?Query $highlightQuery = null,
    ) {
        if ($fields === []) {
            throw EmptyCollectionException::needsOne('A highlight', 'field');
        }

        $patterns = [];

        foreach ($fields as $field) {
            if (isset($patterns[$field->field->pattern])) {
                throw DuplicateKeyException::in('the highlight', $field->field->pattern);
            }

            $patterns[$field->field->pattern] = true;
        }

        if ($fragmentSize !== null && $fragmentSize < 0) {
            throw ValueOutOfRangeException::negative('fragment size', $fragmentSize);
        }

        if ($numberOfFragments !== null && $numberOfFragments < 0) {
            throw ValueOutOfRangeException::negative('number of fragments', $numberOfFragments);
        }

        $this->fields = $fields;
    }

    /**
     * @param list<HighlightField> $fields
     */
    public function withFields(array $fields): self
    {
        return new self($fields, $this->type, $this->tags, $this->fragmentSize, $this->numberOfFragments, $this->order, $this->encoder, $this->requireFieldMatch, $this->highlightQuery);
    }

    public function withType(?HighlighterType $type): self
    {
        return new self($this->fields, $type, $this->tags, $this->fragmentSize, $this->numberOfFragments, $this->order, $this->encoder, $this->requireFieldMatch, $this->highlightQuery);
    }

    public function withTags(?HighlightTags $tags): self
    {
        return new self($this->fields, $this->type, $tags, $this->fragmentSize, $this->numberOfFragments, $this->order, $this->encoder, $this->requireFieldMatch, $this->highlightQuery);
    }

    public function withFragmentSize(?int $fragmentSize): self
    {
        return new self($this->fields, $this->type, $this->tags, $fragmentSize, $this->numberOfFragments, $this->order, $this->encoder, $this->requireFieldMatch, $this->highlightQuery);
    }

    public function withNumberOfFragments(?int $numberOfFragments): self
    {
        return new self($this->fields, $this->type, $this->tags, $this->fragmentSize, $numberOfFragments, $this->order, $this->encoder, $this->requireFieldMatch, $this->highlightQuery);
    }

    public function withOrder(?HighlightOrder $order): self
    {
        return new self($this->fields, $this->type, $this->tags, $this->fragmentSize, $this->numberOfFragments, $order, $this->encoder, $this->requireFieldMatch, $this->highlightQuery);
    }

    public function withEncoder(?HighlightEncoder $encoder): self
    {
        return new self($this->fields, $this->type, $this->tags, $this->fragmentSize, $this->numberOfFragments, $this->order, $encoder, $this->requireFieldMatch, $this->highlightQuery);
    }

    public function withRequireFieldMatch(?bool $requireFieldMatch): self
    {
        return new self($this->fields, $this->type, $this->tags, $this->fragmentSize, $this->numberOfFragments, $this->order, $this->encoder, $requireFieldMatch, $this->highlightQuery);
    }

    public function withHighlightQuery(?Query $highlightQuery): self
    {
        return new self($this->fields, $this->type, $this->tags, $this->fragmentSize, $this->numberOfFragments, $this->order, $this->encoder, $this->requireFieldMatch, $highlightQuery);
    }

    /**
     * @return array{type?: value-of<HighlighterType>, pre_tags?: non-empty-list<string>, post_tags?: non-empty-list<string>, fragment_size?: int, number_of_fragments?: int, order?: value-of<HighlightOrder>, encoder?: value-of<HighlightEncoder>, require_field_match?: bool, highlight_query?: array<string, mixed>, fields: non-empty-array<string, mixed>}
     */
    public function toArray(): array
    {
        $highlight = [];

        if ($this->type !== null) {
            $highlight['type'] = $this->type->value;
        }

        if ($this->tags !== null) {
            $highlight['pre_tags'] = $this->tags->preTags;
            $highlight['post_tags'] = $this->tags->postTags;
        }

        if ($this->fragmentSize !== null) {
            $highlight['fragment_size'] = $this->fragmentSize;
        }

        if ($this->numberOfFragments !== null) {
            $highlight['number_of_fragments'] = $this->numberOfFragments;
        }

        if ($this->order !== null) {
            $highlight['order'] = $this->order->value;
        }

        if ($this->encoder !== null) {
            $highlight['encoder'] = $this->encoder->value;
        }

        if ($this->requireFieldMatch !== null) {
            $highlight['require_field_match'] = $this->requireFieldMatch;
        }

        if ($this->highlightQuery !== null) {
            $highlight['highlight_query'] = $this->highlightQuery->toArray();
        }

        $highlight['fields'] = array_merge(...array_map(static fn(HighlightField $field): array => $field->toArray(), $this->fields));

        return $highlight;
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
