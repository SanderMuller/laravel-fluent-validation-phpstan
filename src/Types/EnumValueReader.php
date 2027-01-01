<?php declare(strict_types=1);

namespace SanderMuller\LaravelFluentValidationPhpstan\Types;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\Accessory\AccessoryNumericStringType;
use PHPStan\Type\Constant\ConstantBooleanType;
use PHPStan\Type\FloatType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\IntersectionType;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

/**
 * Reads the values an `enum(...)` base lets through.
 *
 * Laravel passes the raw value to `tryFrom()`, which converts a scalar to the
 * backing type. So an int enum also accepts `'2'` and `2.0`. A boolean converts
 * to 1 or 0, for a string enum too, so `false` matches `'0'` and not `''`.
 *
 * @internal
 */
final readonly class EnumValueReader
{
    public function __construct(
        private CallArguments $arguments,
        private ReflectionProvider $reflectionProvider,
    ) {}

    /**
     * Null when the argument is not one certain backed enum.
     */
    public function read(StaticCall|MethodCall $call, Scope $scope): ?Type
    {
        $argument = $this->arguments->value($call, 'type', 0);
        $classNames = $argument instanceof Expr ? $scope->getType($argument)->getConstantStrings() : [];

        if (count($classNames) !== 1 || ! $this->reflectionProvider->hasClass($classNames[0]->getValue())) {
            return null;
        }

        $types = [];

        foreach ($this->reflectionProvider->getClass($classNames[0]->getValue())->getEnumCases() as $case) {
            $value = $case->getBackingValueType();

            if ($value instanceof Type) {
                array_push($types, $value, ...$this->convertedTypes($value));
            }
        }

        return $types === [] ? null : TypeCombinator::union(...$types);
    }

    /**
     * The types of the other scalars that `tryFrom()` converts to a case value.
     *
     * @return list<Type>
     */
    private function convertedTypes(Type $caseValue): array
    {
        $types = [];

        if ($caseValue->isInteger()->yes()) {
            $types = [new FloatType(), new IntersectionType([new StringType(), new AccessoryNumericStringType()])];
        } elseif ($caseValue->isNumericString()->yes()) {
            $types = [new IntegerType(), new FloatType()];
        }

        foreach ([true, false] as $boolean) {
            if (in_array((string) (int) $boolean, array_map(strval(...), $caseValue->getConstantScalarValues()), true)) {
                $types[] = new ConstantBooleanType($boolean);
            }
        }

        return $types;
    }
}
