<?php declare(strict_types=1);

namespace SanderMuller\LaravelFluentValidationPhpstan\Types;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;

/**
 * Reads an argument off a rule-chain call, whether it is passed by name or by
 * position.
 */
final readonly class CallArguments
{
    /**
     * Whether the flag is certainly `true`. Anything less certain reads as
     * false, which for `strict` is the wider of the two types.
     */
    public function isTrue(StaticCall|MethodCall $call, string $name, int $position, Scope $scope): bool
    {
        $value = $this->value($call, $name, $position);

        return $value instanceof Expr && $scope->getType($value)->isTrue()->yes();
    }

    public function value(StaticCall|MethodCall $call, string $name, int $position): ?Expr
    {
        if ($call->isFirstClassCallable()) {
            return null;
        }

        foreach ($call->getArgs() as $index => $arg) {
            if ($this->argMatches($arg, $index, $name, $position)) {
                return $arg->value;
            }
        }

        return null;
    }

    /**
     * Whether the argument can be something other than null or an empty array.
     * An `Arrayable` counts, although PHPStan calls it not iterable.
     */
    public function mayHaveValue(StaticCall|MethodCall $call, string $name, int $position, Scope $scope): bool
    {
        $value = $this->value($call, $name, $position);

        if (! $value instanceof Expr) {
            return array_any($call->getArgs(), static fn (Arg $arg): bool => $arg->unpack);
        }

        $type = $scope->getType($value);

        if ($type->isNull()->yes()) {
            return false;
        }

        return ! $type->isArray()->yes() || ! $type->isIterableAtLeastOnce()->no();
    }

    /**
     * @param  list<MethodCall>  $hops  outermost first
     * @param  string  $method  lower-cased
     */
    public function lastCallValue(array $hops, string $method, string $name, int $position): ?Expr
    {
        foreach ($hops as $hop) {
            if ($hop->name instanceof Identifier && $hop->name->toLowerString() === $method) {
                return $this->value($hop, $name, $position);
            }
        }

        return null;
    }

    private function argMatches(Arg $arg, int $index, string $name, int $position): bool
    {
        if ($arg->name instanceof Identifier) {
            return $arg->name->toString() === $name;
        }

        return ! $arg->unpack && $index === $position;
    }
}
