<?php declare(strict_types=1);

namespace SanderMuller\LaravelFluentValidationPhpstan\Types;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use SanderMuller\FluentValidation\Contracts\FluentRuleContract;
use SanderMuller\FluentValidation\FluentRule;
use SanderMuller\FluentValidation\FluentSchema;
use SanderMuller\LaravelFluentValidationPhpstan\Rules\Support\FactoryInspector;

/**
 * Reads a literal `FluentRule::<base>()->modifier()->...` chain (or the same
 * chain off an injected {@see FluentSchema}) into a {@see FieldRuleChain}, or
 * null when the chain cannot be read. A base outside {@see self::BASES} still
 * reads, with a `mixed` value, so `required()` keeps its key present.
 *
 * @internal
 */
final readonly class RuleChainReader
{
    /** @var array<string, FieldRuleChain::BASE_*> */
    private const array BASES = [
        'string' => FieldRuleChain::BASE_STRING,
        'email' => FieldRuleChain::BASE_STRING,
        'password' => FieldRuleChain::BASE_STRING,
        'url' => FieldRuleChain::BASE_STRING,
        'httpurl' => FieldRuleChain::BASE_STRING,
        'uuid' => FieldRuleChain::BASE_STRING,
        'ulid' => FieldRuleChain::BASE_STRING,
        'ip' => FieldRuleChain::BASE_STRING,
        'ipv4' => FieldRuleChain::BASE_STRING,
        'ipv6' => FieldRuleChain::BASE_STRING,
        'macaddress' => FieldRuleChain::BASE_STRING,
        'json' => FieldRuleChain::BASE_STRING,
        'timezone' => FieldRuleChain::BASE_STRING,
        'hexcolor' => FieldRuleChain::BASE_STRING,
        'activeurl' => FieldRuleChain::BASE_STRING,
        'regex' => FieldRuleChain::BASE_STRING,
        'datetime' => FieldRuleChain::BASE_STRING,
        'numeric' => FieldRuleChain::BASE_NUMERIC,
        'integer' => FieldRuleChain::BASE_NUMERIC,
        'boolean' => FieldRuleChain::BASE_BOOLEAN,
        'accepted' => FieldRuleChain::BASE_ACCEPTED,
        'declined' => FieldRuleChain::BASE_DECLINED,
        'enum' => FieldRuleChain::BASE_ENUM,
        'file' => FieldRuleChain::BASE_FILE,
        'image' => FieldRuleChain::BASE_FILE,
        'array' => FieldRuleChain::BASE_ARRAY,
        'list' => FieldRuleChain::BASE_ARRAY,
        'date' => FieldRuleChain::BASE_DATE,
    ];

    public function __construct(
        private FactoryInspector $factoryInspector,
        private RuleChainModifiers $modifiers,
        private CallArguments $arguments,
        private EnumValueReader $enumValues,
    ) {}

    public function read(Expr $expr, Scope $scope): ?FieldRuleChain
    {
        $hops = [];
        $chain = $expr;

        /**
         * A first-class callable such as `FluentRule::string(...)` is a Closure
         * rule at runtime, which lets any value through.
         */
        while ($expr instanceof MethodCall) {
            if ($expr->isFirstClassCallable()) {
                return null;
            }

            $hops[] = $expr;
            $expr = $expr->var;
        }

        $baseCall = $this->baseCall($expr, $hops, $scope);

        if ($baseCall === null || $baseCall->isFirstClassCallable()) {
            return null;
        }

        /**
         * A static macro is reached through `__callStatic` and types as
         * `mixed`, and a chain ending in `->toArray()` or `->getLabel()` is no
         * rule at all; both are rejected here.
         */
        if (! $this->isRule($scope->getType($baseCall)) || ! $this->isRule($scope->getType($chain))) {
            return null;
        }

        $baseName = $this->methodName($baseCall);

        return $this->modifiers->read(
            $this->base($baseCall, $baseName, $hops, $scope),
            $baseName === 'integer' && $this->arguments->isTrue($baseCall, 'strict', 2, $scope),
            $hops,
            $scope,
            $baseName === 'enum' ? $this->enumValues->read($baseCall, $scope) : null,
        );
    }

    /**
     * `acceptedIf()` replaces the `accepted` rule, so any value can pass then.
     * `declinedIf()` does the same.
     *
     * @param  list<MethodCall>  $hops
     * @return FieldRuleChain::BASE_*|null
     */
    private function base(StaticCall|MethodCall $call, ?string $name, array $hops, Scope $scope): ?string
    {
        if (in_array($name, ['accepted', 'declined'], true)
            && array_any($hops, fn (MethodCall $hop): bool => $this->methodName($hop) === "{$name}if")) {
            return null;
        }

        if ($name === 'array' && $this->arguments->mayHaveValue($call, 'keys', 0, $scope)) {
            return FieldRuleChain::BASE_KEYED_ARRAY;
        }

        return $name === null ? null : self::BASES[$name] ?? null;
    }

    /**
     * The call that picks the base rule: the `FluentRule::` static root, or the
     * innermost hop when the root is a {@see FluentSchema} instance. Takes the
     * hops by reference so the schema hop is not read again as a modifier.
     *
     * @param  list<MethodCall>  $hops  outermost first
     */
    private function baseCall(Expr $root, array &$hops, Scope $scope): StaticCall|MethodCall|null
    {
        if ($root instanceof StaticCall) {
            return $this->factoryInspector->classNameIs($root->class, FluentRule::class) ? $root : null;
        }

        if ($hops === [] || ! (new ObjectType(FluentSchema::class))->isSuperTypeOf($scope->getType($root))->yes()) {
            return null;
        }

        return array_pop($hops);
    }

    private function isRule(Type $type): bool
    {
        return (new ObjectType(FluentRuleContract::class))->isSuperTypeOf($type)->yes();
    }

    private function methodName(StaticCall|MethodCall $call): ?string
    {
        return $call->name instanceof Identifier ? $call->name->toLowerString() : null;
    }
}
