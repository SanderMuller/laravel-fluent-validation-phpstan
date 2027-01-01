<?php declare(strict_types=1);

namespace SanderMuller\LaravelFluentValidationPhpstan\Types;

use PHPStan\Type\ArrayType;
use PHPStan\Type\MixedType;
use PHPStan\Type\TypeCombinator;

/**
 * Types the value of an array with `children()`. Laravel rebuilds it from the
 * child values, so a blank string never reaches `validated()`, and a child that
 * is always there makes the input fail without the array.
 *
 * @internal
 */
final readonly class ArrayWithChildren
{
    /**
     * @param  ValidatedShape|null  $children  null when the child rules cannot be read, or can all be excluded
     */
    public function value(FieldRuleChain $chain, ?ValidatedShape $children): ValidatedShape
    {
        if (! $children instanceof ValidatedShape) {
            return new ValidatedShape($chain->valueType(), false);
        }

        $type = $chain->hasOtherItems() ? $chain->valueType() : $children->type;

        if ($children->keepsParent) {
            return new ValidatedShape(TypeCombinator::intersect($type, new ArrayType(new MixedType(), new MixedType())), true, requiresParent: true);
        }

        return new ValidatedShape($chain->allowsNull() ? TypeCombinator::addNull($type) : $type, false);
    }
}
