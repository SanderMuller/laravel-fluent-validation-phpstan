<?php declare(strict_types=1);

namespace SanderMuller\LaravelFluentValidationPhpstan\Types;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PHPStan\Analyser\Scope;
use PHPStan\Type\Type;
use SanderMuller\FluentValidation\Contracts\FluentRuleContract;

/**
 * Collects the rule strings of a plain Laravel rule value for
 * {@see StringRuleReader}.
 *
 * @internal
 */
final readonly class RuleStringCollector
{
    public function __construct(private RuleArgumentClassifier $ruleArguments) {}

    /**
     * The rules of one value, or null when it is not one certain string or a
     * literal list of strings and rule objects. A string splits on `|`, as
     * Laravel does; a string inside a list does not, so `['regex:/a|b/']` stays
     * one rule. A rule object in a list reads as {@see objectRule()} gives it.
     *
     * @return list<string>|null
     */
    public function collect(Expr $expr, Scope $scope): ?array
    {
        $value = $this->constantString($expr, $scope);

        if ($value !== null) {
            return explode('|', $value);
        }

        if (! $expr instanceof Array_) {
            return null;
        }

        $rules = [];

        foreach ($expr->items as $item) {
            $rule = $item->unpack ? null : $this->constantString($item->value, $scope) ?? $this->objectRule($item->value, $scope);

            if ($rule === null) {
                return null;
            }

            $rules[] = $rule;
        }

        return $rules;
    }

    /**
     * The rule string a rule object stands for here: `sometimes` for a Laravel
     * presence rule such as `Rule::excludeIf()`, which can drop the key, and an
     * empty rule, which matches nothing, for a rule that only narrows the value.
     * A fluent rule that {@see StringRuleReader} left in the list can carry
     * presence modifiers, so it stays unreadable, as does an object that
     * {@see RuleArgumentClassifier::classifyObject()} cannot read.
     */
    private function objectRule(Expr $expr, Scope $scope): ?string
    {
        $type = $scope->getType($expr);

        if (! $type->isObject()->yes() || ! $this->isPlainRuleClass($type)) {
            return null;
        }

        $effects = $this->ruleArguments->classifyObject($type);

        if ($effects === null) {
            return null;
        }

        return in_array(ModifierEffect::Conditional, $effects, true) ? 'sometimes' : '';
    }

    /**
     * Whether every class the object can be is a concrete rule class and no
     * fluent rule. A value typed only by an interface such as `ValidationRule`
     * can be a fluent rule at runtime.
     */
    private function isPlainRuleClass(Type $type): bool
    {
        foreach ($type->getObjectClassReflections() as $classReflection) {
            if ($classReflection->isInterface() || $classReflection->is(FluentRuleContract::class)) {
                return false;
            }
        }

        return true;
    }

    private function constantString(Expr $expr, Scope $scope): ?string
    {
        $constantStrings = $scope->getType($expr)->getConstantStrings();

        return count($constantStrings) === 1 ? $constantStrings[0]->getValue() : null;
    }
}
