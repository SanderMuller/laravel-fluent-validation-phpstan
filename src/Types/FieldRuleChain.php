<?php declare(strict_types=1);

namespace SanderMuller\LaravelFluentValidationPhpstan\Types;

use Illuminate\Http\UploadedFile;
use PhpParser\Node\Expr;
use PHPStan\Type\Accessory\AccessoryNonEmptyStringType;
use PHPStan\Type\Accessory\AccessoryNumericStringType;
use PHPStan\Type\ArrayType;
use PHPStan\Type\BenevolentUnionType;
use PHPStan\Type\BooleanType;
use PHPStan\Type\Constant\ConstantBooleanType;
use PHPStan\Type\Constant\ConstantIntegerType;
use PHPStan\Type\Constant\ConstantStringType;
use PHPStan\Type\ConstantTypeHelper;
use PHPStan\Type\FloatType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\IntersectionType;
use PHPStan\Type\MixedType;
use PHPStan\Type\NeverType;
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
 *
 * @internal
 */
final readonly class FieldRuleChain
{
    public const string BASE_STRING = 'string';

    public const string BASE_NUMERIC = 'numeric';

    /** The plain `integer` rule, which also accepts `true`. */
    public const string BASE_PLAIN_INTEGER = 'plain-integer';

    public const string BASE_BOOLEAN = 'boolean';

    public const string BASE_ACCEPTED = 'accepted';

    public const string BASE_DECLINED = 'declined';

    /** An enum, whose values are in `$enumValues`. */
    public const string BASE_ENUM = 'enum';

    public const string BASE_FILE = 'file';

    public const string BASE_ARRAY = 'array';

    /**
     * An array with a list of allowed keys. Laravel keeps its raw items in
     * `validated()`, so an item can hold more than its `each()` rules describe.
     */
    public const string BASE_KEYED_ARRAY = 'keyed-array';

    /** A date without a format, which also accepts a `DateTimeInterface`. */
    public const string BASE_DATE = 'date';

    /** A date whose format an int or float can match too, or cannot be read. */
    public const string BASE_NUMERIC_DATE = 'numeric-date';

    /**
     * @param  self::BASE_*|null  $base  null when the value cannot be read, which types it as `mixed`
     * @param  bool  $strictInteger  `integer:strict`, which only accepts a PHP `int`
     * @param  bool  $required  a plain `required()`, which rejects null and blank strings whenever the key is validated
     * @param  bool  $conditional  a modifier that can leave the key out of `validated()` even alongside `required()`
     * @param  bool  $present  a plain `present` rule, which keeps the key but lets a blank string through
     * @param  NestedRules  $nested  the item and child rules, which {@see ValidatedShapeResolver} resolves
     * @param  list<self>  $fluentRules  the fluent rules next to plain rules in a list, which the value must pass too
     */
    public function __construct(
        private ?string $base,
        private bool $strictInteger,
        private bool $required,
        private bool $nullable,
        private bool $conditional,
        private bool $present = false,
        public NestedRules $nested = new NestedRules(),
        private ?Type $enumValues = null,
        private array $fluentRules = [],
    ) {}

    /**
     * Whether a presence modifier can leave the key out. This includes `exclude*()`,
     * which also removes the rule from the validator.
     */
    public function isConditional(): bool
    {
        return $this->conditional;
    }

    public function isOptional(): bool
    {
        return ! $this->isRequired() && ! $this->present || $this->conditional;
    }

    /**
     * Without `required()`, Laravel skips every non-implicit rule for a string
     * that trims to empty, so `''` and `'  '` reach `validated()` whatever the
     * base. PHPStan cannot express a whitespace-only string, so the union widens
     * to `string`.
     *
     * @param  Type|null  $itemType  the type of one `each()` item, or null without a readable `each()`
     */
    public function valueType(?Type $itemType = null): Type
    {
        $required = $this->isRequired();
        $types = array_map(static fn (self $rule): Type => $rule->acceptedType($required), $this->fluentRules);
        $type = TypeCombinator::intersect($this->acceptedType($required, $itemType), ...$types);

        return $type instanceof NeverType ? new MixedType() : $type;
    }

    /**
     * @param  bool  $required  whether a rule of this field, in this chain or next to it, rejects null and blank strings
     */
    private function acceptedType(bool $required, ?Type $itemType = null): Type
    {
        if ($this->base === null || $this->base === self::BASE_DATE) {
            return new MixedType();
        }

        $type = $this->baseType($this->base, $itemType ?? new MixedType(true), $required);

        if ($required) {
            return $type;
        }

        $type = TypeCombinator::union($type, new StringType());

        return $this->nullable ? TypeCombinator::addNull($type) : $type;
    }

    public function hasNestedRules(): bool
    {
        return $this->nested->each !== [] || $this->nested->children instanceof Expr;
    }

    public function allowsNull(): bool
    {
        return $this->nullable && ! $this->required;
    }

    /**
     * Whether an array can hold items that its `children()` do not describe: it
     * has allowed keys or `each()` rules too, or its value cannot be read.
     */
    public function hasOtherItems(): bool
    {
        return $this->base !== self::BASE_ARRAY || $this->nested->each !== [];
    }

    /**
     * @param  self::BASE_*  $base
     */
    private function baseType(string $base, Type $itemType, bool $required): Type
    {
        return match ($base) {
            self::BASE_STRING => $required
                ? new IntersectionType([new StringType(), new AccessoryNonEmptyStringType()])
                : new StringType(),
            self::BASE_NUMERIC => $this->strictInteger ? new IntegerType() : $this->numericType(),
            self::BASE_PLAIN_INTEGER => $this->strictInteger
                ? new IntegerType()
                : TypeCombinator::union($this->numericType(), new ConstantBooleanType(true)),
            self::BASE_BOOLEAN => TypeCombinator::union(
                new BooleanType(),
                new ConstantIntegerType(0),
                new ConstantIntegerType(1),
                new ConstantStringType('0'),
                new ConstantStringType('1'),
            ),
            self::BASE_ACCEPTED => $this->oneOf(true, 1, '1', 'yes', 'on', 'true'),
            self::BASE_DECLINED => $this->oneOf(false, 0, '0', 'no', 'off', 'false'),
            self::BASE_ENUM => $this->enumValues ?? new MixedType(),
            self::BASE_FILE => new ObjectType(UploadedFile::class),
            self::BASE_ARRAY, self::BASE_KEYED_ARRAY => new ArrayType(
                new BenevolentUnionType([new IntegerType(), new StringType()]),
                $base === self::BASE_ARRAY ? $itemType : new MixedType(true),
            ),
            self::BASE_DATE => new MixedType(),
            self::BASE_NUMERIC_DATE => TypeCombinator::union(new IntegerType(), new FloatType(), new StringType()),
        };
    }

    /**
     * `accepted` and `declined` reject an absent or blank value themselves.
     */
    private function isRequired(): bool
    {
        return $this->required
            || in_array($this->base, [self::BASE_ACCEPTED, self::BASE_DECLINED], true)
            || array_any($this->fluentRules, static fn (self $rule): bool => $rule->isRequired());
    }

    private function numericType(): Type
    {
        return TypeCombinator::union(
            new IntegerType(),
            new FloatType(),
            new IntersectionType([new StringType(), new AccessoryNumericStringType()]),
        );
    }

    private function oneOf(bool|int|string ...$values): Type
    {
        return TypeCombinator::union(...array_map(ConstantTypeHelper::getTypeFromValue(...), $values));
    }
}
