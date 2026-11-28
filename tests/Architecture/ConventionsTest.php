<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Aggregation;
use Mezinn\ElasticsearchQueryBuilder\Node;
use Mezinn\ElasticsearchQueryBuilder\NodeBuilder;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\ScoreFunction;
use Mezinn\ElasticsearchQueryBuilder\Query\Query;
use Mezinn\ElasticsearchQueryBuilder\Sort\NestedSort;
use Mezinn\ElasticsearchQueryBuilder\Sort\Sort;
use Mezinn\ElasticsearchQueryBuilder\Suggest\Suggester;

/*
 * The classes of src/ the filter accepts, found by path, so that a new class falls under these
 * rules without a change here.
 */
$classes = static function (Closure $accepts): array {
    $root = dirname(__DIR__, 2) . '/src/';
    $classes = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $file) {
        $reflection = new ReflectionClass('Mezinn\ElasticsearchQueryBuilder\\' . str_replace(['/', '.php'], ['\\', ''], mb_substr((string) $file, mb_strlen($root))));

        if (!$reflection->isInterface() && !$reflection->isEnum() && $accepts($reflection)) {
            $classes[$reflection->getShortName()] = [$reflection];
        }
    }

    ksort($classes);

    return $classes;
};

/*
 * The contract a class name promises. NestedSort is the "nested" option of a field sort, named as in
 * Elasticsearch, not a sort of its own.
 */
$contractOf = static fn(ReflectionClass $class): ?string => match (true) {
    $class->getName() === NestedSort::class => null,
    str_ends_with($class->getShortName(), 'Query') => Query::class,
    str_ends_with($class->getShortName(), 'Aggregation') => Aggregation::class,
    str_ends_with($class->getShortName(), 'Sort') => Sort::class,
    str_ends_with($class->getShortName(), 'Suggester') => Suggester::class,
    str_ends_with($class->getShortName(), 'Builder') => NodeBuilder::class,
    str_ends_with($class->getNamespaceName(), 'FunctionScore') && str_ends_with($class->getShortName(), 'Function') => ScoreFunction::class,
    default => null,
};

$isCollection = static fn(ReflectionClass $class): bool => $class->hasMethod('with') && $class->hasMethod('without');

/*
 * PHP 8.5 reports a "self" return type by the name of the class; earlier versions report "self".
 */
$returnsSelf = static fn(ReflectionClass $class, string $method): bool => in_array(
    (string) $class->getMethod($method)->getReturnType(),
    ['self', $class->getName()],
    true,
);

$hasPublicConstructor = static fn(ReflectionClass $class): bool => $class->getConstructor()?->isPublic() ?? false;

it('implements what its name promises', function (ReflectionClass $class) use ($contractOf): void {
    expect($class->implementsInterface((string) $contractOf($class)))->toBeTrue();
})->with(static fn(): array => $classes(static fn(ReflectionClass $class): bool => $contractOf($class) !== null));

it('copies a node with any constructor argument changed', function (ReflectionClass $class) use ($returnsSelf): void {
    foreach ($class->getConstructor()?->getParameters() ?? [] as $parameter) {
        $method = 'with' . ucfirst($parameter->getName());

        expect($class->hasMethod($method))->toBeTrue(sprintf('%s::%s() is missing', $class->getName(), $method));

        $copy = $class->getMethod($method);

        expect($copy->isPublic())->toBeTrue()
            ->and($copy->getNumberOfParameters())->toBe(1)
            ->and((string) $copy->getParameters()[0]->getType())->toBe((string) $parameter->getType())
            ->and($returnsSelf($class, $method))->toBeTrue(sprintf('%s::%s() should return self', $class->getName(), $method));
    }
})->with(static fn(): array => $classes(static fn(ReflectionClass $class): bool => $class->implementsInterface(Node::class)
    && $hasPublicConstructor($class)
    && !$isCollection($class)));

it('copies a collection with an entry added or removed', function (ReflectionClass $class) use ($returnsSelf): void {
    expect($returnsSelf($class, 'with'))->toBeTrue()
        ->and($returnsSelf($class, 'without'))->toBeTrue();
})->with(static fn(): array => $classes($isCollection));

it('keeps the state of a node private, but for the key it is listed under', function (ReflectionClass $class): void {
    $public = array_map(static fn(ReflectionProperty $property): string => $property->getName(), $class->getProperties(ReflectionProperty::IS_PUBLIC));

    expect(array_values(array_diff($public, ['field', 'name'])))->toBe([]);
})->with(static fn(): array => $classes(static fn(ReflectionClass $class): bool => $class->implementsInterface(Node::class)));
