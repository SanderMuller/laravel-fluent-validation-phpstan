<?php declare(strict_types=1);

namespace SanderMuller\LaravelFluentValidationPhpstan\Types;

use PHPStan\Type\Type;

/**
 * The type of one field or `each()` item in `validated()`, and whether its
 * nested rules can drop it.
 *
 * @internal
 */
final readonly class ValidatedShape
{
    /**
     * @param  bool  $keepsParent  false when the nested rules can leave nothing, or cannot be read; {@see FieldRuleChain::isOptional()} covers the field's own modifiers
     * @param  bool  $requiresParent  true when a certain `children()` key makes the input fail without the field, `required()` or not
     */
    public function __construct(
        public Type $type,
        public bool $keepsParent,
        public bool $requiresParent = false,
    ) {}
}
