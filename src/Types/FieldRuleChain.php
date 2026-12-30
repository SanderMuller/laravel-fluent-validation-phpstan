<?php declare(strict_types=1);

namespace SanderMuller\LaravelFluentValidationPhpstan\Types;

use Illuminate\Http\UploadedFile;
use PhpParser\Node\Expr;
use PHPStan\Type\Accessory\AccessoryNonEmptyStringType;
use PHPStan\Type\Accessory\AccessoryNumericStringType;
use PHPStan\Type\ArrayType;
use PHPStan\Type\BenevolentUnionType;
use PHPStan\Type\BooleanType;
use PHPStan\Type\Constant\ConstantIntegerType;
use PHPStan\Type\Constant\ConstantStringType;
use PHPStan\Type\FloatType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\IntersectionType;
use PHPStan\Type\MixedType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

/**
 * What one literal `FluentRule::<base>()->...` chain guarantees about the value
 * `validated()` returns for its key.
 *
 * `validated()` never casts, so every type here is the set of raw inputs the
 * chain lets through — `integer()` passes `'12'` and `12.0` unchanged.
 */
final readonly class FieldRuleChain
{
    public const string BASE_STRING = 'string';

    public const string BASE_NUMERIC = 'numeric';

    public const string BASE_BOOLEAN = 'boolean';

    public const string BASE_FILE = 'file';

    public const string BASE_ARRAY = 'array';

    /**
     * An array with a list of allowed keys. Laravel keeps its raw items in
     * `validated()`, so the `each()` rules say nothing about them.
     */
    public const string BASE_KEYED_ARRAY = 'keyed-array';

    /** A date without a format, which also accepts a `DateTimeInterface`. */
    public const string BASE_DATE = 'date';

    /** A date whose format only a string can match. */
    public const string BASE_FORMATTED_DATE = 'formatted-date';

    /** A date whose format an int or float can match too. */
    public const string BASE_NUMERIC_DATE = 'numeric-date';

    /**
     * @param  self::BASE_*|null  $base  null when the value cannot be read, which types it as `mixed`
     * @param  bool  $strictInteger  `integer:strict`, which only accepts a PHP `int`
     * @param  bool  $required  a plain `required()`, which rejects null and blank strings whenever the key is validated
     * @param  bool  $conditional  a modifier that can leave the key out of `validated()` even alongside `required()`
     * @param  bool  $present  a plain `present` rule, which keeps the key but lets a blank string through
     * @param  Expr|null  $each  the argument of `each()`, which {@see ValidatedShapeResolver} resolves
     */
    public function __construct(
        private ?string $base,
        private bool $strictInteger,
        private bool $required,
        private bool $nullable,
        private bool $conditional,
        private bool $present = false,
        public ?Expr $each = null,
    ) {}

    /**
     * Whether a modifier can drop the rule itself, and not only the key.
     */
    public function isConditional(): bool
    {
        return $this->conditional;
    }

    public function isOptional(): bool
    {
        return ! $this->required && ! $this->present || $this->conditional;
    }

    /**
     * Without `required()`, Laravel skips every non-implicit rule for a string
     * that trims to empty, so `''` and `'  '` reach `validated()` whatever the
     * base. PHPStan cannot express a whitespace-only string, so the union widens
     * to `string`.
     *
     * @param  Type|null  $itemType  the type of one `each()` item, or null when it cannot be read
     */
    public function valueType(?Type $itemType = null): Type
    {
        if ($this->base === null || $this->base === self::BASE_DATE) {
            return new MixedType();
        }

        $type = $this->baseType($this->base, $itemType ?? new MixedType(true));

        if ($this->required) {
            return $type;
        }

        $type = TypeCombinator::union($type, new StringType());

        return $this->nullable ? TypeCombinator::addNull($type) : $type;
    }

    /**
     * @param  self::BASE_*  $base
     */
    private function baseType(string $base, Type $itemType): Type
    {
        return match ($base) {
            self::BASE_STRING, self::BASE_FORMATTED_DATE => $this->required
                ? new IntersectionType([new StringType(), new AccessoryNonEmptyStringType()])
                : new StringType(),
            self::BASE_NUMERIC => $this->strictInteger
                ? new IntegerType()
                : TypeCombinator::union(
                    new IntegerType(),
                    new FloatType(),
                    new IntersectionType([new StringType(), new AccessoryNumericStringType()]),
                ),
            self::BASE_BOOLEAN => TypeCombinator::union(
                new BooleanType(),
                new ConstantIntegerType(0),
                new ConstantIntegerType(1),
                new ConstantStringType('0'),
                new ConstantStringType('1'),
            ),
            self::BASE_FILE => new ObjectType(UploadedFile::class),
            self::BASE_ARRAY, self::BASE_KEYED_ARRAY => new ArrayType(
                new BenevolentUnionType([new IntegerType(), new StringType()]),
                $base === self::BASE_ARRAY ? $itemType : new MixedType(true),
            ),
            self::BASE_DATE => new MixedType(),
            self::BASE_NUMERIC_DATE => TypeCombinator::union(new IntegerType(), new FloatType(), new StringType()),
        };
    }
}
