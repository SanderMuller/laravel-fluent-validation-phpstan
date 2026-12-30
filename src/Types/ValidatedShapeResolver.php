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
 * strings and rule objects; a value that is neither keeps its key as `mixed`
 * and optional. The rules inside a literal `each()` are read the same way.
 *
 * Plain rules must be read too: an extension such as calebdw/phpstan-laravel
 * also types `validated()`, PHPStan unions the results, and an optional key
 * here would make that extension's required key optional as well.
 */
final readonly class ValidatedShapeResolver
{
    public function __construct(
        private RulesArrayReader $rulesArrayReader,
        private RuleChainReader $chainReader,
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
            $optional = ! $chain instanceof FieldRuleChain || $chain->isOptional() || ! $value->keepsParent;
            $hasRequiredKey = $hasRequiredKey || ! $optional;

            $builder->setOffsetValueType(new ConstantStringType($key), $value->type, $optional);
        }

        return new ValidatedShape($builder->getArray(), $hasRequiredKey);
    }

    private function value(FieldRuleChain $chain, Scope $scope): ValidatedShape
    {
        if (! $chain->each instanceof Expr) {
            return new ValidatedShape($chain->valueType(), true);
        }

        $item = $this->item($chain->each, $scope);

        return new ValidatedShape($chain->valueType($item?->type), $item instanceof ValidatedShape && $item->keepsParent);
    }

    /**
     * What one `each()` item holds, or null when that is unknown.
     *
     * Laravel leaves an array out of `validated()` when it has nested rules, and
     * rebuilds it from the nested values. So an array whose items all lack their
     * optional keys disappears, `required()` or not. When every nested rule is
     * excluded, no nested rule is left and the array comes back with its raw,
     * unvalidated items, so rules that can all be excluded say nothing.
     */
    private function item(Expr $each, Scope $scope): ?ValidatedShape
    {
        if ($each instanceof Array_) {
            $chains = $this->rulesArrayReader->read($each, $scope) ?? [];

            return $this->hasLastingRule($chains) ? $this->shape($chains, $scope) : null;
        }

        $chain = $this->chainReader->read($each, $scope);

        return $this->hasLastingRule([$chain]) && $chain instanceof FieldRuleChain ? $this->value($chain, $scope) : null;
    }

    /**
     * @param  array<FieldRuleChain|null>  $chains
     */
    private function hasLastingRule(array $chains): bool
    {
        return array_filter($chains, static fn (?FieldRuleChain $chain): bool => $chain instanceof FieldRuleChain && ! $chain->isConditional()) !== [];
    }
}
