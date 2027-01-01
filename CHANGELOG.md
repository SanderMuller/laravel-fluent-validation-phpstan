# Changelog

All notable changes to `laravel-fluent-validation-phpstan` will be documented in this file.

## 1.1.1 - 2027-01-01

### Changed

- Typed `field()` with an array rule and `children()` like `array()->children()`, so PHPStan can report new errors there (#37).

### Fixed

- Fixed `field()->required()->rule('array')->children([...])` typing its key as always present, although `validated()` can leave it out (#37).

**Full changelog:** https://github.com/SanderMuller/laravel-fluent-validation-phpstan/compare/1.1.0...1.1.1

## 1.1.0 - 2027-01-01

### Added

- Added types for fluent rules inside a list, such as `['required', FluentRule::string()]`. These fields were an optional `mixed` before (#36).

### Changed

- PHPStan can report new errors in code that uses these fields, because their types are now more precise (#36).

**Full changelog:** https://github.com/SanderMuller/laravel-fluent-validation-phpstan/compare/1.0.0...1.1.0

## 1.0.0 - 2027-01-01

### Added

- Added a [versioning policy](https://github.com/SanderMuller/laravel-fluent-validation-phpstan#versioning): error identifiers and configuration stay stable until 2.0 (#34).

### Changed

- First stable release, with the same behaviour as 0.8.0. Change the version constraint to upgrade:
  ```bash
  composer require --dev "sandermuller/laravel-fluent-validation-phpstan:^1.0"
  ```
- More correct types and rules can come in any release, even when PHPStan then reports new errors (#34).
- Marked all PHP classes as `@internal`, so they can change in any release (#34).

**Full changelog:** https://github.com/SanderMuller/laravel-fluent-validation-phpstan/compare/0.8.0...1.0.0

## 0.8.0 - 2026-12-31

### Added

- Added types for the child rules of `array()->children()`, `addEachRule()` and `mergeEachRules()` (#33).

### Changed

- Arrays with these child rules were `mixed` and now have a type, so PHPStan can report new errors (#33).
- An array key with a `children()` rule that is always present is now certain, even without `required()` (#33).

### Fixed

- Fixed `array()->required()->children()` typing its key as always present when every child is optional (#33).

**Full changelog:** https://github.com/SanderMuller/laravel-fluent-validation-phpstan/compare/0.7.0...0.8.0

## 0.7.0 - 2026-12-30

### Added

- Added string types for `email()`, `password()`, `dateTime()` and formats such as `url()` and `uuid()` (#32).
- Added types for `enum()`, `accepted()` and `declined()`, based on the raw values Laravel accepts (#32).

### Changed

- Values that were `mixed` now have a type, so PHPStan can report new errors (#32).
- `Level::from($data['level'])` on a validated int-backed enum is now an error from PHPStan level 7 (#32). Cast first:
  ```php
  Level::from((int) $data['level']);
  ```

### Fixed

- Fixed the plain `integer` rule's type leaving out `true`, which Laravel accepts (#32).

**Full changelog:** https://github.com/SanderMuller/laravel-fluent-validation-phpstan/compare/0.6.0...0.7.0

## 0.6.0 - 2026-12-30

### Breaking

- Raised the minimum PHP version to 8.4. On PHP 8.3, stay on `^0.5`.

### Added

- Added types for `file()`, `image()`, `array()`, `list()` and `date()->format()` in `validated()` and `RuleSet::from()` shapes (#31).
- Added item types for literal `each()` rules, such as `array<array{id: int}>` (#31).
- Added the `validated()` shape to `$request->safe()` on fluent form requests (#31).
  Requires a `laravel-fluent-validation` release after 1.61.4. On older releases `safe()` keeps its declared type.

### Changed

- Values that were `mixed` now have a type, so PHPStan can report new errors (#31).
- A required array becomes an optional key when its `each()` rules can leave nothing (#31).

### Internal

- CI now tests PHP 8.4, 8.5 and 8.6 (#24).

**Full changelog:** https://github.com/SanderMuller/laravel-fluent-validation-phpstan/compare/0.5.2...0.6.0

## 0.5.2 - 2026-12-07

<!-- verified-sha: c0072cb0f0f94beca0ef7d9f559215084df5eb8f -->
### Fixed

- `validated()` and `RuleSet::from()` shapes now read plain Laravel rules, such as `'required|string'` or `['required', 'string', Rule::in(['a', 'b'])]`. Before, such a key was always an optional `mixed`. [calebdw/phpstan-laravel](https://github.com/calebdw/phpstan-laravel) also types `FormRequest::validated()`, and PHPStan unions the results of both extensions, so a key it typed as required became optional and reading it reported `offsetAccess.notFound`.
  
  `required`, `accepted` and `declined` keep the key present, `present` keeps it but lets a blank string through, and the conditional presence rules make it optional. One `string`, `integer`, `numeric` or `boolean` rule types the value the way the fluent bases do. A fluent rule or a `Rule::when()` inside a list still makes the key an optional `mixed`.
  
- `rule('REQUIRED')` no longer marks a key as required. Laravel only treats `required` as a presence rule in the spelling it maps to `Required`, so an upper-case `REQUIRED` lets an absent key through.
  

Keys that were `mixed` are now typed, so PHPStan may report new, correct errors where code relied on `mixed`.

**Full Changelog**: https://github.com/SanderMuller/laravel-fluent-validation-phpstan/compare/0.5.1...0.5.2

## 0.5.1 - 2026-11-19

<!-- verified-sha: 4c2f6ce3e846b03b2205e2aa4963626f21d5947f -->
### Fixed

- `NoUnboundedArrayEachRule` now checks `$rules->array()->each(...)` and `$rules->list()->each(...)` in a `schema(FluentSchema $rules)` method. Before, it only recognized the static `FluentRule::array()` / `FluentRule::list()` form and `new ArrayRule()`, so an unbounded chain written against the schema builder was never reported.
  
  Projects that use `schema()` may see new, correct errors. Add `->max(N)`, `->between(N, M)` or `->exactly(N)`, or suppress with the `sandermuller.fluentValidation.noUnboundedArrayEach` identifier.
  

### What's Changed

* Update CHANGELOG for 0.5.0 by @SanderMuller in https://github.com/SanderMuller/laravel-fluent-validation-phpstan/pull/14
* Drop the PHPStan pin in rector-check by @SanderMuller in https://github.com/SanderMuller/laravel-fluent-validation-phpstan/pull/15
* build(deps): bump peter-evans/create-pull-request from 8.1.1 to 8.1.2 by @dependabot[bot] in https://github.com/SanderMuller/laravel-fluent-validation-phpstan/pull/16
* build(deps): bump peter-evans/create-pull-request from 8.1.2 to 8.1.3 by @dependabot[bot] in https://github.com/SanderMuller/laravel-fluent-validation-phpstan/pull/17

**Full Changelog**: https://github.com/SanderMuller/laravel-fluent-validation-phpstan/compare/0.5.0...0.5.1

## 0.5.0 - 2026-10-28

<!-- verified-sha: 22d804b68508de478a8c3b7cc4e7df145a412241 -->
### Added

- `$request->validated()` on a `final` FormRequest that uses `HasFluentRules` now resolves to the shape its rules enforce, not `mixed` (#12). The shape is read from the literal array its `schema()` (or own `rules()`) returns, using the same mapping as `RuleSet::from()`.
  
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
  - `validated('key', $default)` adds the default's type for an optional key, and returns the default's type for a key the rules don't declare.
    
  - Laravel's `mixed` stays in place for:
    
    - a non-final class, because a subclass can change its rules;
    - a class that declares both `schema()` and `rules()`;
    - a `passedValidation()`, `validated()`, `validator()`, `createDefaultValidator()` or `getValidatorInstance()` override;
    - a body other than a single `return [...]` or `return RuleSet::from([...])`;
    - a dotted key, or a default that may be a `Closure`.
    
  - `prepareForValidation()` is fine, because the rules still decide the shape.
    
  
  Requests that read `validated()` may see new, correct errors. An optional key reads as `T|null` even after a `$request->has('key')` guard, so pass a default or make the rule `required()`.
  

**Full Changelog**: https://github.com/SanderMuller/laravel-fluent-validation-phpstan/compare/0.4.1...0.5.0

## 0.4.1 - 2026-10-28

<!-- verified-sha: e368e4bbca9c7a69927df18c94c750073066ac54 -->
### Fixed

- `required()` now keeps its key present in the inferred `RuleSet::from()` shape even when the value can't be typed (#10). `FluentRule::enum(Role::class)->required()` resolved to `role?: mixed` and reported false `offsetAccess.notFound` errors; it now resolves to `role: mixed`. The same applies to every other base outside `string`, `integer`, `numeric` and `boolean`, such as `date()`, `email()` and `field()`.
- `->rule(...)` no longer makes the whole key unreadable (#10). The argument is classified by rule name:
  - `'required'` and `'nullable'` act like their methods.
  - Laravel's presence rules make the key optional, as strings (`exclude_if:...`, `sometimes`, `required_with:...`) or as objects (`Rule::excludeIf()`, `Rule::requiredIf()`, `ProhibitedIf`, including app subclasses of them).
  - Any other rule keeps the base type, including `Password::default()`, closures, `'max:255'` and `['max', 10]`. So `string()->required()->rule(Password::default())` now resolves to `non-empty-string`.
  - `Rule::when()`, compilable rules and an argument that isn't one literal value still turn the key into an optional `mixed`.
  

`when()`, `unless()`, `whenInput()` and macros, including macros Larastan types, still make a key optional, because they can add `sometimes` or `exclude`.

**Full Changelog**: https://github.com/SanderMuller/laravel-fluent-validation-phpstan/compare/0.4.0...0.4.1

## 0.4.0 - 2026-10-28

<!-- verified-sha: f78bede643ae3c836387d812f4e35e04511410e4 -->
### Added

- `RuleSet::from([...])` with a literal rules array now resolves to `RuleSet<array{...}>`, so `validate()` and `check()->validated()` return the shape the rules enforce at runtime instead of `array<string, mixed>` (#8). Requires `sandermuller/laravel-fluent-validation` 1.36 or later; on older versions the extension leaves `from()` untouched.
  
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
  | `string()` | `non-empty-string` | `string` |
  | `integer()`, `numeric()` | `int\|float\|numeric-string` | `int\|float\|string` |
  | `integer(strict: true)` | `int` | `int\|string` |
  | `boolean()` | `bool\|0\|1\|'0'\|'1'` | `bool\|0\|1\|string` |
  
  - A key without `required()` is optional and also admits `string`, because Laravel skips non-implicit rules for a string that trims to empty.
  - `nullable()` adds `null` only without `required()`.
  - Conditional presence modifiers (`sometimes()`, `requiredIf()`, `exclude*()`, `missing*()`, `prohibited*()`, `present*()`, `filled()`) make the key optional.
  - `rule()`, `whenInput()`, macros, other bases and non-literal values turn that key into an optional `mixed`. Dotted, wildcard, numeric or computed keys leave the whole return type at `array<string, mixed>`.
  
  Projects on laravel-fluent-validation 1.36 may see new, correct errors where code reads a key the rules don't declare.
  

### Internal

- Replaced the abandoned `rector/type-perfect` dev dependency with `tomasvotruba/type-coverage` `^2.5.1`, which now bundles it.

**Full Changelog**: https://github.com/SanderMuller/laravel-fluent-validation-phpstan/compare/0.3.0...0.4.0

## 0.3.0 - 2026-07-20

### Added

#### `rules()` now resolves to the class's own `schema()` return type

`HasFluentRules::rules()` is declared `array<string, mixed>|RuleSet`. That union is the honest runtime type — the trait passes `schema()`'s value straight through, and a `schema()` may legitimately return either — but it is too wide at every call site. Code that was clean before migrating `rules()` to `schema()` started failing:

```
Cannot call method merge() on array<string, mixed>|SanderMuller\FluentValidation\RuleSet.
  [identifier=method.nonObject]

Generator expects value type array{SanderMuller\FluentValidation\RuleSet, string},
array{array<string, mixed>|SanderMuller\FluentValidation\RuleSet, 'delete_interactions'} given.
  [identifier=generator.valueType]
```
Two shapes hit it: a subclass extending its parent through `parent::rules()->merge([...])`, and test data providers yielding `$request->rules()` into a provider typed `array{RuleSet}`. Both are correct code, and the error count grows with each request converted to `schema()`.

The package now ships a dynamic return type extension that resolves `rules()` to the concrete class's `schema()` return type — `RuleSet` for a `schema(FluentSchema $rules): RuleSet`, `array` for one returning `array`. Instance calls and `parent::` / `self::` / `static::` calls are both covered.

It replicates the trait's own gates rather than matching on the method name, so it stays silent where the trait would: a `schema()` whose first parameter isn't a `FluentSchema` is an unrelated method and is left alone, as is a class declaring its own `rules()`.

No configuration. Registering `extension.neon` — automatic with `phpstan/extension-installer` — is enough.

Sourced from production dogfooding of a large in-flight `rules()` → `schema()` migration.

### Internal

- The minimum `sandermuller/laravel-fluent-validation` dev requirement moved to `^1.33.0`, the first release carrying the `schema()` builder this extension reasons about. Consumers are unaffected — the package has never required the runtime library.
- `AddSeeTestAnnotationRector` is now skipped. The `@see` it adds resolves to an import of a test class, and `tests/` is `export-ignore`d, so the import was unresolvable in a consumer's vendor directory.

**Full Changelog**: https://github.com/SanderMuller/laravel-fluent-validation-phpstan/compare/0.2.0...0.3.0

## 0.1.0 - 2026-04-22

First public release of `sandermuller/laravel-fluent-validation-phpstan`, a PHPStan extension that flags misuse of [`sandermuller/laravel-fluent-validation`](https://github.com/sandermuller/laravel-fluent-validation) in consumer projects.

### What ships

One rule:

- **`NoUnboundedArrayEachRule`** — identifier `sandermuller.fluentValidation.noUnboundedArrayEach`.

Flags `FluentRule::array()->each(...)` and `FluentRule::list()->each(...)` chains that have no upper-bound constraint. An unbounded array validated with per-item rules — especially `->exists()`, closure rules, custom `Rule` objects, or anything hitting the database — scales linearly with payload size. A caller that sends 10,000 items runs 10,000 per-item checks. Left unchecked, this is a classic N+1 / DoS footgun.

The rule fires on any `->each(...)` call whose receiver is an `ArrayRule` and whose chain has no `->max(N)`, `->between(N, M)`, `->exactly(N)`, no predefined key whitelist, and no rule-string bound (`->rule('max:10')`, `->rule(['max', 10])`, `->rule('size:3')`, `->rule('between:1,5')`).

See README for configuration (`namespaces`, `excludeNamespaces`, `boundingMethods`, `boundingRuleStringPrefixes`), escape hatches (identifier ignore, per-path suppression), and known limitations (helper-method origin, macro-registered bounders, dynamic keys, unknown-origin receivers).

### Compatibility

- PHP 8.2, 8.3, 8.4
- PHPStan ^2.1.8
- Laravel 11, 12, 13 (host-app validation code; the extension itself has no runtime Laravel dependency)
- `sandermuller/laravel-fluent-validation` ^1.19

CI matrix: 17 cells (`PHP {8.2, 8.3, 8.4} × Laravel {^11.0, ^12.0, ^13.0} × stability {prefer-lowest, prefer-stable}` minus `PHP 8.2 × ^13.0` — Laravel 13 requires PHP ≥8.3).

### Install

```bash
composer require --dev sandermuller/laravel-fluent-validation-phpstan
```
With [`phpstan/extension-installer`](https://github.com/phpstan/extension-installer) the rule auto-registers. Otherwise include the extension manually:

```neon
includes:
    - vendor/sandermuller/laravel-fluent-validation-phpstan/extension.neon
```
## What's Changed

* Bump peter-evans/create-pull-request from 7.0.8 to 8.1.1 by @dependabot[bot] in https://github.com/SanderMuller/laravel-fluent-validation-phpstan/pull/1

## New Contributors

* @dependabot[bot] made their first contribution in https://github.com/SanderMuller/laravel-fluent-validation-phpstan/pull/1

**Full Changelog**: https://github.com/SanderMuller/laravel-fluent-validation-phpstan/commits/0.1.0
