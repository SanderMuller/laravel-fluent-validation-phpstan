# Fluent-Validation PHPStan rules

[![Latest Version on Packagist](https://img.shields.io/packagist/v/sandermuller/laravel-fluent-validation-phpstan.svg?style=flat-square)](https://packagist.org/packages/sandermuller/laravel-fluent-validation-phpstan)
[![Tests](https://img.shields.io/github/actions/workflow/status/sandermuller/laravel-fluent-validation-phpstan/run-tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/sandermuller/laravel-fluent-validation-phpstan/actions/workflows/run-tests.yml)
[![PHPStan](https://img.shields.io/github/actions/workflow/status/sandermuller/laravel-fluent-validation-phpstan/phpstan.yml?branch=main&label=phpstan&style=flat-square)](https://github.com/sandermuller/laravel-fluent-validation-phpstan/actions/workflows/phpstan.yml)
[![Total Downloads](https://img.shields.io/packagist/dt/sandermuller/laravel-fluent-validation-phpstan.svg?style=flat-square)](https://packagist.org/packages/sandermuller/laravel-fluent-validation-phpstan)
[![License](https://img.shields.io/packagist/l/sandermuller/laravel-fluent-validation-phpstan.svg?style=flat-square)](LICENSE.md)

PHPStan rules that flag misuse of [`sandermuller/laravel-fluent-validation`](https://github.com/sandermuller/laravel-fluent-validation) in consumer projects.

## Requirements

- PHP 8.4 or higher
- PHPStan 2.1 or higher
- `sandermuller/laravel-fluent-validation` (any version that ships `FluentRule::array()`, `FluentRule::list()`, and `ArrayRule::each/max/between/exactly/rule` — `^1.19` and up)

## Compatibility

| `laravel-fluent-validation-phpstan` | `sandermuller/laravel-fluent-validation` |
|---|---|
| `^0.1` | `^1.19` |
| `^0.4` | `^1.19`, and `^1.36` for the [`RuleSet::from()` validated shape](#rulesetfrom-validated-shape) |
| `^0.6` to `^0.8`, `^1.0` | as `^0.4`, and `^1.62` for the [`safe()` shape](#safe-on-fluent-formrequests) |

## Installation

```bash
composer require --dev sandermuller/laravel-fluent-validation-phpstan
```

With [`phpstan/extension-installer`](https://github.com/phpstan/extension-installer) the rules auto-register. Otherwise include the extension in your `phpstan.neon`:

```neon
includes:
    - vendor/sandermuller/laravel-fluent-validation-phpstan/extension.neon
```

## Rules

### `NoUnboundedArrayEachRule`

Flags `FluentRule::array()->each(...)` (and `FluentRule::list()->each(...)`) chains that have no upper-bound constraint. The `$rules->array()` / `$rules->list()` form in a `schema(FluentSchema $rules)` method is checked the same way. An unbounded array validated with per-item rules — especially `->exists()`, closure rules, or anything that hits the database — scales linearly with payload size. A caller that sends 10,000 items runs 10,000 per-item checks. Left unchecked, this is a classic N+1 / DoS footgun.

The rule fires on any `->each(...)` call whose receiver is an `ArrayRule` and whose chain has no `->max(N)`, `->between(N, M)`, `->exactly(N)`, and no predefined key whitelist. A rule-string form (`->rule('max:10')`, `->rule(['max', 10])`, `->rule('size:3')`, `->rule('between:1,5')`) also counts as a bound.

```php
namespace App\Http\Requests;

use SanderMuller\FluentValidation\FluentRule;

// reported — no upper bound, per-item DB hit runs once per payload entry
FluentRule::array()->each(FluentRule::string()->exists('users', 'id'));

// fine — explicit ceiling on array size
FluentRule::array()->max(100)->each(FluentRule::string()->exists('users', 'id'));

// fine — trailing bound, chain still classified as bounded
FluentRule::array()->each(FluentRule::string()->exists('users', 'id'))->max(100);

// fine — keys constrained at the factory, array shape is bounded
FluentRule::array(['email', 'name'])->each(FluentRule::string());

// fine — rule-string escape hatch
FluentRule::array()->rule('max:50')->each(FluentRule::string());
```

**Identifier:** `sandermuller.fluentValidation.noUnboundedArrayEach` (stable across versions — suppressions written against this identifier will not rot across minor/patch releases).

**Message:**

> `FluentRule::array()->each(...)` (or `FluentRule::list()->each(...)`) has no upper bound. Unbounded arrays combined with per-item rules (e.g. `exists`, closures) can generate large query counts on big payloads. Add `->max(N)`, `->between(N, M)`, `->exactly(N)`, or constrain keys via `FluentRule::array([...])`.

#### Configuration

```neon
parameters:
    fluentValidationNoUnboundedArrayEach:
        namespaces:
            - App            # default
        excludeNamespaces: []
        boundingMethods:
            - max            # defaults
            - between
            - exactly
        boundingRuleStringPrefixes:
            - max            # defaults
            - size
            - between
```

`namespaces` restricts analysis to chains declared in the listed namespace prefixes (matched against `Scope::getNamespace()`, `str_starts_with`-style). `excludeNamespaces` subtracts; useful for bootstrap / response contract code where a raw `each(...)` without a bound is known-safe.

`boundingMethods` lists fluent methods that count as an upper bound when they appear in the chain. Extend this list when you've registered `ArrayRule::macro('boundedBy', ...)` or similar — e.g. add `boundedBy` so chains using your macro are treated as bounded. Values are lowercase-insensitive (PHP method calls are case-insensitive at runtime; the rule matches the same way).

`boundingRuleStringPrefixes` lists Laravel validation-rule prefixes that count as an upper bound when seen inside `->rule(...)` or `->rule([...])` hops. Extend when your codebase uses a bound-equivalent custom prefix (for example, an `in:...` allowlist where the cardinality of the `in` list is itself the cap, or a project-specific `MyRule::cap:N`).

#### Escape hatches

**Single line**, when the payload is bounded by something the rule can't see (a paginator cap, an upstream form, a feature-flag check):

```php
// @phpstan-ignore-next-line sandermuller.fluentValidation.noUnboundedArrayEach
FluentRule::array()->each(FluentRule::string()->exists('users', 'id'));
```

**Per project**, when a whole subsystem legitimately deals in small, bounded-by-convention arrays:

```neon
parameters:
    ignoreErrors:
        -
            identifier: sandermuller.fluentValidation.noUnboundedArrayEach
            paths:
                - app/Console/Commands/*
```

PHPStan's default `reportUnmatchedIgnoredErrors: true` will turn stale identifier ignores into errors when the underlying call is removed or bounded — keep that default on, so suppressions don't silently hide real fixes.

#### Known limitations

- **Helper-method origin.** `$this->makeBuilder()->each(...)` — when the `ArrayRule` comes from a method return, the factory *type* is known but the *chain* that built it isn't visible. The rule skips this case (zero-false-positive policy). If you want the rule to fire, inline the factory call or add the bound at the helper's definition.
- **Macro-registered bounders.** `ArrayRule::macro('boundedBy', fn (int $n) => $this->max($n))` is invisible to static analysis — the rule will flag chains using your custom bounder unless you add its name to `boundingMethods` in your `phpstan.neon` (see Configuration above).
- **Dynamic keys.** `FluentRule::array($keysVar)->each(...)` is only flagged when the chain also lacks a `max`/`between`/`exactly` hop; PHPStan can't prove the dynamic `$keysVar` is non-empty at analysis time.
- **Unknown-origin receivers.** `$this->builder->each(...)` where `$this->builder` is an injected `ArrayRule` property is not flagged. Same rationale as helper-method origin.

### Out of scope

- `ArrayRule::children(...)` — children are a fixed set, no unbounded risk.
- Per-item DB-heavy rules specifically (`->exists()`, closures). The MVP flags any unbounded `each(...)` regardless of what's inside, to avoid false negatives. Suppress via identifier ignore for cheap-per-item cases.
- Autofix. There is no unambiguous "correct" bound; the rule stays advisory.

## Type extensions

Beyond the rules, the package teaches PHPStan to infer types the runtime API can't declare. No configuration; registering `extension.neon` is enough.

### `rules()` on classes using `HasFluentRules`

`HasFluentRules::rules()` is declared `array<string, mixed>|RuleSet`, because the trait passes `schema()`'s value straight through and a `schema()` may legitimately return either. That union is honest at runtime but too wide at each call site, so code that was clean before migrating `rules()` to `schema()` starts failing:

```php
final class SessionStartedRequest extends BasePlayerRequest
{
    public function rules(): RuleSet
    {
        // Cannot call method merge() on array<string, mixed>|RuleSet.
        return parent::rules()->merge(['position' => FluentRule::integer()->required()]);
    }
}
```

The extension resolves `rules()` to the concrete class's `schema()` return type — `RuleSet` above, so `merge()` resolves. It applies to instance calls and to `parent::`/`self::`/`static::` calls, and mirrors the trait's own gate: a `schema()` whose first parameter isn't a `FluentSchema` is an unrelated method and is left alone, as is a class that declares its own `rules()`.

### `RuleSet::from([...])` validated shape

With `laravel-fluent-validation` 1.36 or later, whose `RuleSet` is generic, `RuleSet::from()` called with a literal rules array resolves to `RuleSet<array{...}>`, so `validate()` and `check()->validated()` return the shape the rules enforce at runtime:

```php
$data = RuleSet::from([
    'id' => FluentRule::integer()->required(),
    'title' => FluentRule::string()->nullable(),
])->validate($payload);

// array{id: float|int|numeric-string, title?: string|null}
```

`validated()` never casts, so each type is the set of raw inputs the chain lets through:

| Base | With `required()` | Without `required()` |
| --- | --- | --- |
| `string()`, `email()`, `password()`, `dateTime()` and formats such as `url()`, `uuid()` and `regex()` | `non-empty-string` | `string` |
| `integer()`, `numeric()` | `int\|float\|numeric-string` | `int\|float\|string` |
| `integer(strict: true)` | `int` | `int\|string` |
| `boolean()` | `bool\|0\|1\|'0'\|'1'` | `bool\|0\|1\|string` |
| `accepted()` | `true\|1\|'1'\|'yes'\|'on'\|'true'` | the same, because `accepted()` needs no `required()` |
| `declined()` | `false\|0\|'0'\|'no'\|'off'\|'false'` | the same |
| `enum(Status::class)`, string-backed | `'draft'\|'published'` | `string` |
| `enum(Level::class)`, int-backed | `1\|2\|true\|float\|numeric-string` | `1\|2\|true\|float\|string` |
| `file()`, `image()` | `UploadedFile` | `UploadedFile\|string` |
| `date()->format('d-m-Y')` | `non-empty-string` | `string` |
| `date()->format('Y')` | `int\|float\|string` | `int\|float\|string` |
| `array()`, `list()` | `array<array-key, mixed>` | `array<array-key, mixed>\|string` |
| `array()->each([...])` | `array<array-key, array{...}>` | `array<array-key, array{...}>\|string` |
| `array()->children([...])` | `array{...}` | `array{...}` |

- A key without `required()` is optional. It also admits `string`, because Laravel skips every non-implicit rule for a string that trims to empty, and `''` or `'  '` reaches `validated()` unchanged.
- `nullable()` adds `null` only without `required()`, which rejects null.
- A conditional presence modifier (`sometimes()`, `requiredIf()`, `exclude*()`, `missing*()`, `prohibited*()`, `present*()`, `filled()`) makes the key optional.
- `rule()` is read by rule name. `rule('required')` and `rule('nullable')` act like their methods (Laravel ignores an upper-case `REQUIRED`, and so does the extension), Laravel's presence rules (`exclude*`, `sometimes`, `required_*`, `prohibited*`, `missing*`, `present*`, `filled`, and objects such as `Rule::excludeIf()` or `Rule::requiredIf()`) make the key optional, and any other rule, `Password::default()` or a closure included, keeps the type.
- `date_format` also accepts a number that matches, so a format that prints one, such as `Y` or `Ymd`, admits `int` and `float`. Laravel splits the format on commas, so one such part is enough. `date()` without a format stays `mixed`.
- `each()` reads its literal rules the same way, for a keyed array and for a single rule. When no item is sure to keep a value, for example because every key inside is optional, the array's own key is optional too, even with `required()`: Laravel drops an array whose nested rules leave nothing. When every nested rule can be excluded, the items are `mixed`.
- `array(['a', 'b'])->each([...])` types its items as `mixed`, because Laravel keeps the raw items of an array with allowed keys.
- `file()` and `image()` read as `UploadedFile`, which a form request always holds for an upload. The rule itself also accepts any other Symfony `File`, for example one passed to `RuleSet::validate()`.
- `enum()` holds the raw value, not the enum. Laravel converts a scalar to the backing type first, so an int-backed enum also accepts `2.0` and `'2'`, `true` when a case is `1`, and `false` when a case is `0`. Cast before you build an int-backed enum: `Level::from((int) $data['level'])`.
- The `enum()` type leaves out an enum instance and a `Stringable`, which the rule accepts. User input never holds one, but your own code can add one, for example in `validationData()`, in a merged nested array or in data passed to `RuleSet::validate()`.
- `acceptedIf()` and `declinedIf()` replace the base rule, so the value is `mixed` and the key optional.
- `addEachRule()` and `mergeEachRules()` extend the `each()` shape, and a merged key replaces the earlier one.
- With `children()`, the child rules decide whether the array's key is present. One child that is always there makes the key present, even without `required()`. When every child is optional, the key is optional too, even with `required()`.
- `children()` together with `each()` or with allowed keys, as in `array(['a', 'b'])`, types the array as `array<array-key, mixed>`. `field()->children()` stays `mixed`, because Laravel keeps the unvalidated keys there. With `rule('array')` or `rule('list')` it is read like `array()->children()`.
- Any other base (`field()`, `anyOf()`) or an unlisted constraint method types the value as `mixed`, but `required()` still keeps the key present.
- A plain Laravel rule, such as `'required|string'` or `['required', 'string', Rule::in(['a', 'b'])]`, is read the same way: `required`, `accepted` and `declined` keep the key present and reject blank values, `present` keeps the key, the presence rules above make it optional, and one `string`, `integer`, `numeric` or `boolean` rule types the value. `integer` without `numeric` or `strict` also admits `true`, which Laravel accepts. Without exactly one type rule, the value is `mixed`.
- In a list with fluent rules, such as `['required', FluentRule::string()]`, the value has to pass every rule, and one `required` keeps the key present. A `Rule::when()` or a fluent rule with a conditional modifier, such as `excludeIf()`, turns the key into an optional `mixed`. Nested rules on a fluent rule in a list, such as `each()`, aren't read, and they make the key optional, even with `required`.
- `when()`, `unless()`, `whenInput()`, `Rule::when()`, a macro, a `rule()` argument that is not one literal value, or a value that is neither a literal `FluentRule::` (or `FluentSchema`) call nor a literal Laravel rule turns that key into an optional `mixed`.
- A dotted, wildcard or numeric key, a spread or a non-literal key leaves the whole return type at the declared `array<string, mixed>`.
- On an older `laravel-fluent-validation`, `RuleSet` is not generic and the extension leaves `from()` untouched.

### `validated()` on fluent FormRequests

`$request->validated()` on a `final` FormRequest that uses `HasFluentRules` resolves to the same shape `RuleSet::from()` gets, read from the literal array its `schema()` (or its own `rules()`) returns:

```php
final class StoreVideoRequest extends FormRequest
{
    use HasFluentRules;

    public function schema(FluentSchema $rules): array
    {
        return [
            'title' => $rules->string()->required(),
            'duration' => FluentRule::integer(),
        ];
    }
}

$request->validated();               // array{title: non-empty-string, duration?: float|int|string}
$request->validated('title');        // non-empty-string
$request->validated('duration', 0);  // float|int|string
```

- `validated('key', $default)` adds the default's type when the key is optional, and returns the default's type for a key the rules don't declare. A dotted key or a default that may be a `Closure` keeps Laravel's `mixed`.
- The body must be a single `return [...]` or `return RuleSet::from([...])`. A spread, `parent::rules()`, a merge or any other statement keeps `mixed`.
- `validated()` keeps `mixed` when:
  - the class isn't `final`, because a subclass could change its rules;
  - it declares both `schema()` and `rules()`, which the trait merges;
  - it overrides `passedValidation()`, `validated()`, `validator()`, `createDefaultValidator()` or `getValidatorInstance()`.
- `prepareForValidation()` only changes the input the rules then check, so it doesn't stop the inference.
- A value that depends on `$this` reads as an optional `mixed`.
- With [`calebdw/phpstan-laravel`](https://github.com/calebdw/phpstan-laravel) installed, a fluent rule in a `rules()` method that returns an array reads as an optional `mixed`, because that package adds its own reading. Use `schema()`, or return a `RuleSet`.
- PHPStan can't connect `$request->has('key')` to `validated()`, so an optional key still reads as `T|null` after such a guard. Pass a default, `validated('key', $fallback)`, or make the rule `required()` when the key is always sent.

### `safe()` on fluent FormRequests

`$request->safe()` resolves to `ValidatedInput<array{...}>` with the shape `validated()` gets, under the same conditions. It needs `laravel-fluent-validation` 1.62 or later; on an older release `safe()` keeps its declared type. With [`calebdw/phpstan-laravel`](https://github.com/calebdw/phpstan-laravel) installed, `input()`, `only()`, `except()`, `collect()` and property and array access on the result are typed from that shape. When `rules()` returns an array, phpstan-laravel adds its own reading of it, in which a fluent rule is `mixed`, so reads of those fields stay `mixed`. Use `schema()`, or return a `RuleSet`.

## Versioning

This package follows [SemVer](https://semver.org). These parts stay stable until the next major version:

- the error identifiers
- the configuration keys, and what their values mean

A type or a rule that becomes more correct is not a breaking change, even when PHPStan then reports new errors. Such a change can come in any release, and the release notes mention it.

The PHP classes are internal. Use the package through `extension.neon`, not through its classes.

## Testing

```bash
composer test
```

Before opening a PR, run the full pipeline (Pint, Rector, PHPStan, tests):

```bash
composer qa
```

## Changelog

See [CHANGELOG.md](CHANGELOG.md) for release notes.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md).

## License

MIT. See [LICENSE.md](LICENSE.md).
