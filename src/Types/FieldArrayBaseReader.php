<?php declare(strict_types=1);

namespace SanderMuller\LaravelFluentValidationPhpstan\Types;

use Illuminate\Validation\Rules\ArrayRule;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;

/**
 * Finds the array base of a `field()` that has child rules next to an `array`
 * rule. Laravel then rebuilds the value from the child rules, as it does for an
 * `array()` with `children()`, so the key disappears when no child has a value.
 *
 * @internal
 */
final readonly class FieldArrayBaseReader
{
    public function __construct(
        private CallArguments $arguments,
        private NestedRulesReader $nestedRules,
    ) {}

    /**
     * @param  list<MethodCall>  $hops  outermost first
     * @return FieldRuleChain::BASE_ARRAY|FieldRuleChain::BASE_KEYED_ARRAY|null
     */
    public function read(array $hops, Scope $scope): ?string
    {
        if ($hops === [] || ! $this->nestedRules->hasNestedRules($hops[0])) {
            return null;
        }

        foreach ($hops as $hop) {
            $rule = $hop->name instanceof Identifier && $hop->name->toLowerString() === 'rule'
                ? $this->arguments->value($hop, 'rule', 0)
                : null;
            $base = $rule instanceof Expr ? $this->arrayBase($scope->getType($rule)) : null;

            if ($base !== null) {
                return $base;
            }
        }

        return null;
    }

    /**
     * Only an exact `array` or `list` rule rebuilds the value. A `Rule::array()`
     * may hold allowed keys, which keep the unvalidated items, so it always reads
     * as an array with keys.
     *
     * @return FieldRuleChain::BASE_ARRAY|FieldRuleChain::BASE_KEYED_ARRAY|null
     */
    private function arrayBase(Type $rule): ?string
    {
        if ((new ObjectType(ArrayRule::class))->isSuperTypeOf($rule)->yes()) {
            return FieldRuleChain::BASE_KEYED_ARRAY;
        }

        $constantArrays = $rule->getConstantArrays();

        if (count($constantArrays) === 1 && count($constantArrays[0]->getValueTypes()) === 1) {
            $rule = $constantArrays[0]->getValueTypes()[0];
        }

        return in_array($rule->getConstantScalarValues(), [['array'], ['list']], true) ? FieldRuleChain::BASE_ARRAY : null;
    }
}
