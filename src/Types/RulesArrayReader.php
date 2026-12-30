<?php declare(strict_types=1);

namespace SanderMuller\LaravelFluentValidationPhpstan\Types;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PHPStan\Analyser\Scope;

/**
 * Reads a literal rules array into the {@see FieldRuleChain} of each key.
 */
final readonly class RulesArrayReader
{
    public function __construct(
        private RuleChainReader $chainReader,
        private StringRuleReader $stringRuleReader,
    ) {}

    /**
     * Null when a key hides the shape. A value that cannot be read has a null
     * chain.
     *
     * @return array<string, FieldRuleChain|null>|null
     */
    public function read(Array_ $rules, Scope $scope): ?array
    {
        $chains = [];

        foreach ($rules->items as $item) {
            $key = $item->unpack || ! $item->key instanceof Expr ? null : $this->literalKey($item->key, $scope);

            if ($key === null || array_key_exists($key, $chains)) {
                return null;
            }

            $chains[$key] = $this->chainReader->read($item->value, $scope)
                ?? $this->stringRuleReader->read($item->value, $scope);
        }

        return $chains;
    }

    private function literalKey(Expr $key, Scope $scope): ?string
    {
        $constantStrings = $scope->getType($key)->getConstantStrings();

        if (count($constantStrings) !== 1) {
            return null;
        }

        $value = $constantStrings[0]->getValue();

        if (str_contains($value, '.') || str_contains($value, '*') || $value === (string) (int) $value) {
            return null;
        }

        return $value;
    }
}
