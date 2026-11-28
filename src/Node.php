<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder;

use JsonSerializable;
use stdClass;

/**
 * A JSON object in an Elasticsearch request body: a query, an aggregation, a sort and so on.
 *
 * Composite nodes hold other nodes and render them in place, so toArray() returns the native
 * request structure, ready for any client. Nodes are immutable: with*() methods return a copy
 * with one part replaced and check the invariants again.
 */
interface Node extends JsonSerializable
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(): array;

    /**
     * @return array<string, mixed>|stdClass an empty node is "{}", never "[]"
     */
    public function jsonSerialize(): array|stdClass;
}
