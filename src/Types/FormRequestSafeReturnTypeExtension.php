<?php declare(strict_types=1);

namespace SanderMuller\LaravelFluentValidationPhpstan\Types;

use Illuminate\Foundation\Http\FormRequest;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\Generic\GenericObjectType;
use PHPStan\Type\Type;
use SanderMuller\FluentValidation\ValidatedInput;

/**
 * Narrows `$request->safe()` on a fluent FormRequest to
 * `ValidatedInput<array{...}>`, with the shape `validated()` gets.
 *
 * Inert against a `laravel-fluent-validation` release whose `ValidatedInput` is
 * not generic: building a `GenericObjectType` on a non-generic class would
 * report a bogus type. `safe([...])` returns an array and is not typed here.
 *
 * @internal
 */
final readonly class FormRequestSafeReturnTypeExtension implements DynamicMethodReturnTypeExtension
{
    public function __construct(
        private FormRequestShapeResolver $resolver,
        private SchemaRulesResolver $schemaRules,
        private CallArguments $arguments,
        private ReflectionProvider $reflectionProvider,
    ) {}

    public function getClass(): string
    {
        return FormRequest::class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return $methodReflection->getName() === 'safe'
            && $this->schemaRules->isDeclaredByTrait($methodReflection)
            && $this->reflectionProvider->hasClass(ValidatedInput::class)
            && $this->reflectionProvider->getClass(ValidatedInput::class)->isGeneric();
    }

    public function getTypeFromMethodCall(
        MethodReflection $methodReflection,
        MethodCall $methodCall,
        Scope $scope,
    ): ?Type {
        if ($methodCall->isFirstClassCallable() || ! $this->returnsValidatedInput($methodCall, $scope)) {
            return null;
        }

        $classReflections = $scope->getType($methodCall->var)->getObjectClassReflections();

        if (count($classReflections) !== 1) {
            return null;
        }

        $shape = $this->resolver->resolve($classReflections[0]);

        return $shape instanceof Type ? new GenericObjectType(ValidatedInput::class, [$shape]) : null;
    }

    private function returnsValidatedInput(MethodCall $methodCall, Scope $scope): bool
    {
        $keys = $this->arguments->value($methodCall, 'keys', 0);

        return $keys instanceof Expr
            ? $scope->getType($keys)->isNull()->yes()
            : $methodCall->getArgs() === [];
    }
}
