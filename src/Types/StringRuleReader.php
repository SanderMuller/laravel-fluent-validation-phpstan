<?php declare(strict_types=1);

namespace SanderMuller\LaravelFluentValidationPhpstan\Types;

use PhpParser\Node\Expr;
use PHPStan\Analyser\Scope;

/**
 * Reads a plain Laravel rule value, such as `'required|string'` or
 * `['required', 'string', 'regex:/a|b/']`, into a {@see FieldRuleChain}, or
 * null when {@see RuleStringCollector} cannot collect its rules.
 *
 * Laravel validates every rule of a key, and `validated()` never casts, so a
 * rule outside the presence and type families below can only narrow the value
 * and is ignored, and so is a misspelled name.
 *
 * A type, `nullable` or conditional name matches in any case, because a wrong
 * match there only widens the type. Laravel runs a presence rule on an absent
 * or blank value only when `Str::studly()` turns its name into an entry of
 * `Validator::$implicitRules`, so `REQUIRED` is no presence rule and
 * {@see self::PRESENCE} matches the studly name exactly.
 *
 * @internal
 */
final readonly class StringRuleReader
{
    /** @var array<string, FieldRuleChain::BASE_*> */
    private const array BASES = [
        'string' => FieldRuleChain::BASE_STRING,
        'numeric' => FieldRuleChain::BASE_NUMERIC,
        'integer' => FieldRuleChain::BASE_NUMERIC,
        'int' => FieldRuleChain::BASE_NUMERIC,
        'boolean' => FieldRuleChain::BASE_BOOLEAN,
        'bool' => FieldRuleChain::BASE_BOOLEAN,
    ];

    /**
     * Studly names of the rules that keep the key in `validated()`. All but
     * `Present` also reject a null or blank value: `Accepted` and `Declined`
     * call `validateRequired()` before they check the value.
     *
     * @var array<string, bool>  studly name => rejects a blank value
     */
    private const array PRESENCE = ['Required' => true, 'Accepted' => true, 'Declined' => true, 'Present' => false];

    /**
     * Prefixes of the rules that can leave the key out of `validated()`.
     * {@see isConditional()} excludes `required` and `present` themselves.
     *
     * @var list<string>
     */
    private const array CONDITIONAL_PREFIXES = ['sometimes', 'filled', 'exclude', 'missing', 'prohibit', 'required', 'present'];

    public function __construct(private RuleStringCollector $collector) {}

    public function read(Expr $expr, Scope $scope): ?FieldRuleChain
    {
        $rules = $this->collector->collect($expr, $scope);

        if ($rules === null) {
            return null;
        }

        $names = [];
        $presence = [];
        $strictInteger = false;

        foreach ($rules as $rule) {
            $parts = explode(':', $rule, 2);
            $name = strtolower(trim($parts[0]));
            $names[] = $name;
            $presence[] = self::PRESENCE[ucfirst(trim($parts[0]))] ?? null;
            $strictInteger = $strictInteger || (in_array($name, ['integer', 'int'], true) && ($parts[1] ?? null) === 'strict');
        }

        return new FieldRuleChain(
            $this->base($names),
            $strictInteger,
            in_array(true, $presence, true),
            in_array('nullable', $names, true),
            array_filter($names, $this->isConditional(...)) !== [],
            in_array(false, $presence, true),
        );
    }

    /**
     * `integer` accepts `true`, unless `numeric` next to it rejects that.
     *
     * @param  list<string>  $names
     * @return FieldRuleChain::BASE_*|null
     */
    private function base(array $names): ?string
    {
        $bases = array_values(array_unique(array_values(array_intersect_key(self::BASES, array_flip($names)))));

        if (count($bases) !== 1) {
            return null;
        }

        return $bases[0] === FieldRuleChain::BASE_NUMERIC && ! in_array('numeric', $names, true)
            ? FieldRuleChain::BASE_PLAIN_INTEGER
            : $bases[0];
    }

    private function isConditional(string $name): bool
    {
        if ($name === 'required' || $name === 'present') {
            return false;
        }

        return array_filter(self::CONDITIONAL_PREFIXES, static fn (string $prefix): bool => str_starts_with($name, $prefix)) !== [];
    }
}
