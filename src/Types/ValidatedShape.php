<?php declare(strict_types=1);

namespace SanderMuller\LaravelFluentValidationPhpstan\Types;

use PHPStan\Type\Type;

/**
 * What the rules under one parent, or under each item of an array, leave in
 * `validated()`.
 */
final readonly class ValidatedShape
{
    /**
     * @param  bool  $keepsParent  the rules always leave a value, so the parent key is never dropped
     */
    public function __construct(
        public Type $type,
        public bool $keepsParent,
    ) {}
}
