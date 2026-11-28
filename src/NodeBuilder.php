<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder;

/**
 * Builds a node step by step and checks it when built.
 *
 * Builders are immutable: every step returns a new builder and leaves the one it was called on
 * as it was, so a half-built builder can be shared and extended in different directions.
 */
interface NodeBuilder
{
    public function build(): Node;
}
