<?php declare(strict_types=1);

namespace SanderMuller\LaravelFluentValidationPhpstan\Types;

use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;

/**
 * Collects the nested rules from the hops of an `array()` chain, in the order
 * the chain runs: `each()` and `children()` replace what came before,
 * `addEachRule()` and `mergeEachRules()` extend it, and `withoutEachRules()`
 * drops all of it.
 *
 * @internal
 */
final readonly class NestedRulesReader
{
    /** @var list<string> */
    private const array NESTING = ['each', 'addeachrule', 'mergeeachrules', 'children', 'addchildrule', 'mergechildrules'];

    public function __construct(private CallArguments $arguments) {}

    /**
     * Null when an argument is spread, because these rules decide whether the
     * key stays.
     *
     * @param  list<MethodCall>  $hops  outermost first
     */
    public function read(array $hops): ?NestedRules
    {
        $nested = new NestedRules();

        foreach (array_reverse($hops) as $hop) {
            $nested = $this->apply($hop, $nested);

            if (! $nested instanceof NestedRules) {
                return null;
            }
        }

        return $nested;
    }

    /**
     * Whether a fluent chain declares nested rules, on `field()` too.
     */
    public function hasNestedRules(Expr $chain): bool
    {
        while ($chain instanceof MethodCall) {
            if ($chain->name instanceof Identifier && in_array($chain->name->toLowerString(), self::NESTING, true)) {
                return true;
            }

            $chain = $chain->var;
        }

        return false;
    }

    private function apply(MethodCall $hop, NestedRules $nested): ?NestedRules
    {
        $method = $hop->name instanceof Identifier ? $hop->name->toLowerString() : null;

        if ($method === 'withouteachrules') {
            return new NestedRules();
        }

        /**
         * These can extend earlier child rules, so the hop itself stands in as
         * child rules that cannot be read.
         */
        if (in_array($method, ['addchildrule', 'mergechildrules'], true)) {
            return new NestedRules($nested->each, $hop);
        }

        if (! in_array($method, ['each', 'addeachrule', 'mergeeachrules', 'children'], true)) {
            return $nested;
        }

        $rules = $method === 'addeachrule' ? $this->addedRule($hop) : $this->arguments->value($hop, 'rules', 0);

        if (! $rules instanceof Expr) {
            return null;
        }

        return match ($method) {
            'children' => new NestedRules($nested->each, $rules),
            'each' => new NestedRules([$rules], $nested->children),
            default => new NestedRules([...$nested->each, $rules], $nested->children),
        };
    }

    /**
     * `addEachRule('id', $rule)` as the array `['id' => $rule]`.
     */
    private function addedRule(MethodCall $hop): ?Array_
    {
        $key = $this->arguments->value($hop, 'key', 0);
        $rule = $this->arguments->value($hop, 'rule', 1);

        return $key instanceof Expr && $rule instanceof Expr ? new Array_([new ArrayItem($rule, $key)]) : null;
    }
}
