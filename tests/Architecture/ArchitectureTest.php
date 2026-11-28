<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Builder\AggregationBuilder;
use Mezinn\ElasticsearchQueryBuilder\Exception\ExceptionInterface;
use Mezinn\ElasticsearchQueryBuilder\NodeBuilder;
use Mezinn\ElasticsearchQueryBuilder\Query\Builder\QueryBuilder;

const ROOT = 'Mezinn\ElasticsearchQueryBuilder';

const BUILDERS = [
    ROOT . '\Query\Builder',
    ROOT . '\Aggregation\Builder',
    ROOT . '\Highlight\Builder',
    ROOT . '\Search\Builder',
];

arch('nodes, value objects and response models are immutable')
    ->expect(ROOT)
    ->classes()
    ->toBeReadonly()
    ->ignoring([...BUILDERS, ROOT . '\Exception', ROOT . '\Tests']);

arch('builders build nodes')
    ->expect(BUILDERS)
    ->classes()
    ->toImplement(NodeBuilder::class)
    ->toHaveSuffix('Builder');

arch('query builders build queries')
    ->expect(ROOT . '\Query\Builder')
    ->classes()
    ->toImplement(QueryBuilder::class);

arch('aggregation builders build aggregations')
    ->expect(ROOT . '\Aggregation\Builder')
    ->classes()
    ->toImplement(AggregationBuilder::class);

arch('nodes do not know the builders on top of them')
    ->expect(ROOT)
    ->not->toUse(BUILDERS)
    ->ignoring([...BUILDERS, ROOT . '\Tests']);

arch('queries depend on nothing but fields, scripts and the node contract')
    ->expect(ROOT . '\Query')
    ->not->toUse([ROOT . '\Aggregation', ROOT . '\Sort', ROOT . '\Highlight', ROOT . '\Suggest', ROOT . '\Search', ROOT . '\Response']);

arch('sorts and scripts do not depend on the request around them')
    ->expect([ROOT . '\Sort', ROOT . '\Script'])
    ->not->toUse([ROOT . '\Aggregation', ROOT . '\Highlight', ROOT . '\Suggest', ROOT . '\Search', ROOT . '\Response']);

arch('aggregations, highlights and suggesters do not depend on the request around them')
    ->expect([ROOT . '\Aggregation', ROOT . '\Highlight', ROOT . '\Suggest'])
    ->not->toUse([ROOT . '\Search', ROOT . '\Response']);

arch('the request does not depend on reading responses')
    ->expect(ROOT)
    ->not->toUse(ROOT . '\Response')
    ->ignoring([ROOT . '\Response', ROOT . '\Tests']);

arch('options are string-backed enums')
    ->expect(ROOT)
    ->enums()
    ->toBeStringBackedEnums();

arch('exceptions are final')
    ->expect(ROOT . '\Exception')
    ->classes()
    ->toBeFinal();

arch('exceptions share one interface')
    ->expect(ROOT . '\Exception')
    ->classes()
    ->toImplement(ExceptionInterface::class);

arch('exceptions are named as such')
    ->expect(ROOT . '\Exception')
    ->classes()
    ->toHaveSuffix('Exception');

arch('nothing reaches for globals, magic or output')
    ->expect(ROOT)
    ->not->toUse(['eval', 'extract', 'compact', 'func_get_args', 'call_user_func', 'call_user_func_array', 'var_dump', 'print_r', 'echo', 'error_log', 'serialize', 'unserialize', 'getenv', 'define'])
    ->ignoring(ROOT . '\Tests');
