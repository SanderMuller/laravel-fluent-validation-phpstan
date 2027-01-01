<?php declare(strict_types=1);

namespace SanderMuller\LaravelFluentValidationPhpstan\Types;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PHPStan\Analyser\Scope;
use PHPStan\Type\Constant\ConstantArrayTypeBuilder;
use PHPStan\Type\Constant\ConstantStringType;
use PHPStan\Type\MixedType;
use PHPStan\Type\Type;

/**
 * Builds the `array{...}` that `validated()` returns for a literal rules array.
 *
 * Only flat literal-string keys are supported. A dotted or wildcard key nests or
 * expands the validated data, a numeric-string key becomes an int key, and a
 * spread or computed key hides the shape — each makes the whole array
 * unresolvable so the declared `array<string, mixed>` stays in place. A value
 * is read as a fluent chain, or else as a plain rule string or a list of rule
 * strings, rule objects and fluent rules; a value that is neither keeps its key
 * as `mixed` and optional. The rules inside a literal `each()` or `children()`
 * are read too, except on a fluent rule in a list. An unreadable key inside them
 * only makes the nested values `mixed`.
 *
 * Plain rules must be read too: an extension such as calebdw/phpstan-laravel
 * also types `validated()`, PHPStan unions the results, and an optional key
 * here would make that extension's required key optional as well.
 *
 * @internal
 */
final readonly class ValidatedShapeResolver
{
    public function __construct(
        private RulesArrayReader $rulesArrayReader,
        private RuleChainReader $chainReader,
        private ArrayWithChildren $arrayWithChildren,
    ) {}

    public function resolve(Array_ $rules, Scope $scope): ?Type
    {
        $chains = $this->rulesArrayReader->read($rules, $scope);

        return $chains === null ? null : $this->shape($chains, $scope)->type;
    }

    /**
     * @param  array<string, FieldRuleChain|null>  $chains
     */
    private function shape(array $chains, Scope $scope): ValidatedShape
    {
        $builder = ConstantArrayTypeBuilder::createEmpty();
        $hasRequiredKey = false;

        foreach ($chains as $key => $chain) {
            $value = $chain instanceof FieldRuleChain ? $this->value($chain, $scope) : new ValidatedShape(new MixedType(), false);
            $optional = ! $chain instanceof FieldRuleChain || $this->isOptional($chain, $value);
            $hasRequiredKey = $hasRequiredKey || ! $optional;

            $builder->setOffsetValueType(new ConstantStringType($key), $value->type, $optional);
        }

        return new ValidatedShape($builder->getArray(), $hasRequiredKey);
    }

    private function isOptional(FieldRuleChain $chain, ValidatedShape $value): bool
    {
        return $value->requiresParent
            ? $chain->isConditional()
            : $chain->isOptional() || ! $value->keepsParent;
    }

    private function value(FieldRuleChain $chain, Scope $scope): ValidatedShape
    {
        if ($chain->nested->children instanceof Expr) {
            return $this->arrayWithChildren->value($chain, $this->keyedRules([$chain->nested->children], $scope));
        }

        if ($chain->nested->each === []) {
            return new ValidatedShape($chain->valueType(), true);
        }

        $item = $this->item($chain->nested->each, $scope);

        return new ValidatedShape($chain->valueType($item?->type), $item instanceof ValidatedShape && $item->keepsParent);
    }

    /**
     * What one `each()` item holds, or null when that is unknown.
     *
     * Laravel rebuilds an array with nested rules from the nested values, so it
     * disappears when no item has any of them, `required()` or not. When every
     * nested rule is excluded, the raw, unvalidated items come back instead, so
     * rules that can all be excluded, or dropped with their own nested rules,
     * give null.
     *
     * @param  non-empty-list<Expr>  $each
     */
    private function item(array $each, Scope $scope): ?ValidatedShape
    {
        if (count($each) > 1 || $each[0] instanceof Array_) {
            return $this->keyedRules($each, $scope);
        }

        $chain = $this->chainReader->read($each[0], $scope);

        return $chain instanceof FieldRuleChain && ! $chain->isConditional() ? $this->value($chain, $scope) : null;
    }

    /**
     * @param  non-empty-list<Expr>  $arrays
     */
    private function keyedRules(array $arrays, Scope $scope): ?ValidatedShape
    {
        $chains = $this->rulesArrayReader->readMerged($arrays, $scope) ?? [];

        return $this->hasLastingRule($chains) ? $this->shape($chains, $scope) : null;
    }

    /**
     * @param  array<FieldRuleChain|null>  $chains
     */
    private function hasLastingRule(array $chains): bool
    {
        return array_any($chains, static fn (?FieldRuleChain $chain): bool => $chain instanceof FieldRuleChain && ! $chain->isConditional());
    }
}
