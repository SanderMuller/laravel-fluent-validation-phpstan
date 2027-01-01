<?php declare(strict_types=1);

namespace SanderMuller\LaravelFluentValidationPhpstan\Types;

use PhpParser\Node\Expr;

/**
 * The rules an `array()` chain declares for its items and its fixed keys.
 *
 * @internal
 */
final readonly class NestedRules
{
    /**
     * @param  list<Expr>  $each  the rules of `each()`, then those of every later `addEachRule()` and `mergeEachRules()`
     * @param  Expr|null  $children  the argument of `children()`
     */
    public function __construct(
        public array $each = [],
        public ?Expr $children = null,
    ) {}
}
