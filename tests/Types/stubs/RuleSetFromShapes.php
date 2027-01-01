<?php declare(strict_types=1);

namespace SanderMuller\LaravelFluentValidationPhpstan\Tests\Types\stubs;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\ExcludeIf;
use Illuminate\Validation\Rules\Password;
use SanderMuller\FluentValidation\Contracts\FluentRuleContract;
use SanderMuller\FluentValidation\FluentRule;
use SanderMuller\FluentValidation\FluentSchema;
use SanderMuller\FluentValidation\Rules\FieldRule;
use SanderMuller\FluentValidation\Rules\StringRule;
use SanderMuller\FluentValidation\RuleSet;

use function PHPStan\Testing\assertType;

/**
 * @param  array<string, mixed>  $data
 */
function ruleSetFromBases(array $data): void
{
    $validated = RuleSet::from([
        'name' => FluentRule::string()->required(),
        'count' => FluentRule::integer()->required(),
        'amount' => FluentRule::numeric()->required(),
        'active' => FluentRule::boolean()->required(),
        'id' => FluentRule::integer(strict: true)->required(),
        'size' => FluentRule::numeric()->integer(strict: true)->required(),
    ])->validate($data);

    assertType("array{name: non-empty-string, count: float|int|numeric-string, amount: float|int|numeric-string, active: 0|1|'0'|'1'|bool, id: int, size: int}", $validated);
}

/**
 * Without `required()` a blank string skips every non-implicit rule, so each
 * optional key also admits `string`.
 *
 * @param  array<string, mixed>  $data
 */
function ruleSetFromOptionalKeys(array $data): void
{
    $validated = RuleSet::from([
        'name' => FluentRule::string()->max(255),
        'count' => FluentRule::integer(),
        'active' => FluentRule::boolean(),
        'id' => FluentRule::integer(strict: true),
    ])->validate($data);

    assertType('array{name?: string, count?: float|int|string, active?: 0|1|bool|string, id?: int|string}', $validated);
}

/**
 * @param  array<string, mixed>  $data
 */
function ruleSetFromNullable(array $data): void
{
    $validated = RuleSet::from([
        'optional' => FluentRule::string()->nullable(),
        'required' => FluentRule::integer()->nullable()->required(),
    ])->check($data)->validated();

    assertType('array{optional?: string|null, required: float|int|numeric-string}', $validated);
}

/**
 * A conditional presence modifier makes the key optional even next to
 * `required()`, but `required()` still rejects blank strings whenever it runs.
 *
 * @param  array<string, mixed>  $data
 */
function ruleSetFromConditional(array $data): void
{
    $validated = RuleSet::from([
        'sometimes' => FluentRule::integer()->required()->sometimes(),
        'excluded' => FluentRule::string()->required()->excludeIf('type', 'x'),
        'requiredIf' => FluentRule::string()->requiredIf('type', 'x'),
    ])->validate($data);

    assertType('array{sometimes?: float|int|numeric-string, excluded?: non-empty-string, requiredIf?: string}', $validated);
}

/**
 * @param  array<string, mixed>  $data
 */
function ruleSetFromUnreadable(array $data, StringRuleHolder $holder): void
{
    $validated = RuleSet::from([
        'raw' => FluentRule::string()->required()->rule('nullable'),
        'date' => FluentRule::date()->required(),
        'variable' => $holder->rule,
        'closure' => FluentRule::string(...),
        'closureHop' => FluentRule::string()->required(...),
        'name' => FluentRule::string()->required(),
    ])->validate($data);

    assertType('array{raw: non-empty-string, date: mixed, variable?: mixed, closure?: mixed, closureHop?: mixed, name: non-empty-string}', $validated);
}

/**
 * @param  array<string, mixed>  $data
 */
function ruleSetFromSchemaBuilder(array $data, FluentSchema $rules): void
{
    $validated = RuleSet::from([
        'name' => $rules->string()->required(),
        'count' => $rules->integer(strict: true)->required(),
    ])->validate($data);

    assertType('array{name: non-empty-string, count: int}', $validated);
}

/**
 * `required()` keeps a key present even when its value cannot be read, and a
 * `rule()` that only adds a constraint keeps both presence and type.
 * Laravel treats an upper-case `REQUIRED` as no presence rule.
 *
 * @param  array<string, mixed>  $data
 */
function ruleSetFromRequiredPresence(array $data): void
{
    $validated = RuleSet::from([
        'field' => FluentRule::field()->required(),
        'password' => FluentRule::string()->required()->notIn(['secret'])->rule(Password::default())->confirmed(),
        'closure' => FluentRule::string()->required()->rule(static fn (string $attribute, mixed $value, \Closure $fail): null => null),
        'stringRule' => FluentRule::string()->required()->rule('max:255|alpha'),
        'arrayRule' => FluentRule::integer()->required()->rule(['max', 10]),
        'nativeHop' => FluentRule::string()->required()->dump(),
        'ruleRequired' => FluentRule::integer()->rule('required'),
        'ruleNullable' => FluentRule::string()->rule('nullable'),
        'ruleUpperRequired' => FluentRule::string()->rule('REQUIRED'),
        'ruleStudlyRequired' => FluentRule::string()->rule(' Required '),
    ])->validate($data);

    assertType('array{field: mixed, password: non-empty-string, closure: non-empty-string, stringRule: non-empty-string, arrayRule: float|int|numeric-string, nativeHop: mixed, ruleRequired: float|int|numeric-string, ruleNullable?: string|null, ruleUpperRequired?: string, ruleStudlyRequired: non-empty-string}', $validated);
}

/**
 * A presence rule passed through `rule()` can drop the key, and a rule that
 * expands into arbitrary rules hides it entirely.
 *
 * @param  array<string, mixed>  $data
 */
function ruleSetFromPresenceRules(array $data, bool $flag): void
{
    $validated = RuleSet::from([
        'excludeIf' => FluentRule::string()->required()->rule(Rule::excludeIf($flag)),
        'requiredIf' => FluentRule::string()->rule(Rule::requiredIf($flag)),
        'sometimes' => FluentRule::string()->required()->rule('sometimes'),
        'excludeString' => FluentRule::string()->required()->rule('max:5|exclude_if:type,x'),
        'when' => FluentRule::string()->required()->rule(Rule::when($flag, ['nullable'])),
        'whenHop' => FluentRule::string()->required()->when($flag, static fn (StringRule $rule): StringRule => $rule->nullable()),
        'unknownBaseWhen' => FluentRule::enum(RuleSetFromRole::class)->required()->when($flag, static fn (FieldRule $rule): FieldRule => $rule->sometimes()),
        'dynamicRule' => FluentRule::string()->required()->rule($flag ? 'nullable' : 'max:5'),
        'spacedPipe' => FluentRule::string()->required()->rule('max:5| sometimes'),
        'subclassedExclude' => FluentRule::string()->required()->rule(new AppExcludeIf($flag)),
        'tupleSometimes' => FluentRule::string()->required()->rule(['sometimes']),
        'excludeIfBool' => FluentRule::string()->required()->excludeIf(true),
        'macro' => FluentRule::string()->someMacro()->required(),
        'typedMacro' => FluentRule::string()->required()->typedMacro(),
    ])->validate($data);

    assertType('array{excludeIf?: non-empty-string, requiredIf?: string, sometimes?: non-empty-string, excludeString?: non-empty-string, when?: mixed, whenHop?: mixed, unknownBaseWhen?: mixed, dynamicRule?: mixed, spacedPipe?: non-empty-string, subclassedExclude?: non-empty-string, tupleSometimes?: non-empty-string, excludeIfBool?: non-empty-string, macro?: mixed, typedMacro?: mixed}', $validated);
}

/**
 * A plain rule string or a list of rule strings reads like a fluent chain:
 * Laravel's presence rules decide the key, and one type rule types the value.
 * Laravel treats an upper-case `REQUIRED` as no presence rule, so its key
 * stays optional.
 *
 * @param  array<string, mixed>  $data
 */
function ruleSetFromStringRules(array $data): void
{
    $validated = RuleSet::from([
        'string' => 'required|string|max:255',
        'count' => 'required|integer',
        'strict' => 'required|numeric|integer:strict',
        'alias' => 'required|int',
        'active' => 'required|boolean',
        'optional' => 'string',
        'nullable' => 'nullable|integer',
        'present' => 'present|string',
        'accepted' => 'accepted',
        'declined' => 'declined',
        'list' => ['required', 'string', 'regex:/a|b/'],
        'constant' => StringRuleConstants::RULE,
        'caseAndSpacing' => ' Required | STRING ',
        'upperRequired' => 'REQUIRED|string',
        'upperPresent' => 'PRESENT|string',
        'upperAccepted' => 'ACCEPTED',
        'conflicting' => 'required|string|integer',
        'unknownRule' => 'required|string|custom_rule:x',
        'emptyToken' => 'required||string',
    ])->validate($data);

    assertType("array{string: non-empty-string, count: float|int|numeric-string|true, strict: int, alias: float|int|numeric-string|true, active: 0|1|'0'|'1'|bool, optional?: string, nullable?: float|int|string|true|null, present: string, accepted: mixed, declined: mixed, list: non-empty-string, constant: non-empty-string, caseAndSpacing: non-empty-string, upperRequired?: string, upperPresent?: string, upperAccepted?: mixed, conflicting: mixed, unknownRule: non-empty-string, emptyToken: non-empty-string}", $validated);
}

/**
 * A rule that can leave the key out makes it optional, whatever its spelling.
 *
 * @param  array<string, mixed>  $data
 */
function ruleSetFromConditionalStringRules(array $data): void
{
    $validated = RuleSet::from([
        'sometimes' => 'sometimes|required|string',
        'requiredIf' => 'required_if:type,x|string',
        'camelRequiredIf' => 'requiredIf:type,x|string',
        'excludeIf' => 'required|string|exclude_if:type,x',
        'camelExclude' => 'required|excludeIf:type,x',
        'presentIf' => 'present_if:type,x|string',
        'filled' => 'filled|string',
        'missing' => 'missing',
        'prohibited' => 'prohibited',
        'listSometimes' => ['sometimes', 'required', 'string'],
        'acceptedIf' => 'accepted_if:type,x',
    ])->validate($data);

    assertType('array{sometimes?: non-empty-string, requiredIf?: string, camelRequiredIf?: string, excludeIf?: non-empty-string, camelExclude?: mixed, presentIf?: string, filled?: string, missing?: mixed, prohibited?: mixed, listSometimes?: non-empty-string, acceptedIf?: mixed}', $validated);
}

/**
 * A value that is not one certain rule string or a literal list of them stays
 * unreadable, and so does a list item with a `|`, which Laravel does not split.
 * A `Rule::when()` or a conditional fluent rule in a list can hide a presence
 * rule.
 *
 * @param  array<string, mixed>  $data
 * @param  list<string>  $rules
 */
function ruleSetFromUnreadableStringRules(array $data, bool $flag, string $rule, array $rules, ValidationRule $interfaceRule): void
{
    $validated = RuleSet::from([
        'ternary' => $flag ? 'required|string' : 'nullable|string',
        'variable' => $rule,
        'listPipe' => ['required|string'],
        'listFluent' => ['required', FluentRule::string()->sometimes()],
        'listWhen' => ['required', Rule::when($flag, ['sometimes'])],
        'listInterface' => ['required', $interfaceRule],
        'listSpread' => ['required', ...$rules],
    ])->validate($data);

    assertType('array{ternary?: mixed, variable?: mixed, listPipe?: mixed, listFluent?: mixed, listWhen?: mixed, listInterface?: mixed, listSpread?: mixed}', $validated);
}

/**
 * The value must pass every rule in a list, and one required rule is enough to
 * keep the key. Each fluent rule reads its own modifiers only, so `nullable`
 * next to it does not let null through. An `accepted()` alone does not keep the
 * key, because older versions of laravel-fluent-validation skip it then.
 *
 * @param  array<string, mixed>  $data
 */
function ruleSetFromFluentRulesInLists(array $data): void
{
    $validated = RuleSet::from([
        'outerRequired' => ['required', FluentRule::string()],
        'innerRequired' => [FluentRule::string()->required(), 'max:5'],
        'otherRequired' => ['string', FluentRule::field()->required()],
        'accepted' => ['required', FluentRule::accepted()],
        'acceptedAlone' => ['bail', FluentRule::accepted()],
        'requiredSecond' => [FluentRule::string(), FluentRule::integer()->required()],
        'innerNullableOnly' => ['string', FluentRule::string()->nullable()],
        'item' => FluentRule::array()->required()->each(['tag' => ['required', FluentRule::string()]]),
        'present' => ['present', FluentRule::string()],
        'outerSometimes' => ['sometimes', FluentRule::string()->required()],
        'blank' => [FluentRule::integer(strict: true)],
        'outerNullable' => ['nullable', FluentRule::string()],
        'innerNullable' => [FluentRule::string()->nullable()],
        'requiredNullable' => ['required', FluentRule::string()->nullable()],
        'narrowed' => ['required', 'integer', FluentRule::string()],
        'twoFluent' => [FluentRule::integer()->required(), FluentRule::string()],
        'impossible' => ['required', 'string', FluentRule::array()],
        'ruleObject' => ['required', Rule::in(['a']), FluentRule::string()],
    ])->validate($data);

    assertType('array{outerRequired: non-empty-string, innerRequired: non-empty-string, otherRequired: non-empty-string, accepted: 1|\'1\'|\'on\'|\'true\'|\'yes\'|true, acceptedAlone?: 1|string|true, requiredSecond: numeric-string, innerNullableOnly?: string, item: array<array{tag: non-empty-string}>, present: string, outerSometimes?: non-empty-string, blank?: int|string, outerNullable?: string, innerNullable?: string|null, requiredNullable: non-empty-string, narrowed: numeric-string, twoFluent: numeric-string, impossible: mixed, ruleObject: non-empty-string}', $validated);
}

/**
 * An `exclude*()` on a fluent rule in a list lets the raw value through or drops
 * the key, also next to a plain `required`. An array with nested rules can
 * disappear, and its items are not read here.
 *
 * @param  array<string, mixed>  $data
 */
function ruleSetFromUnreadableFluentRulesInLists(array $data, FluentRuleContract $rule): void
{
    $validated = RuleSet::from([
        'excludeIf' => ['required', FluentRule::string()->excludeIf('type', 'x')],
        'exclude' => ['required', FluentRule::string()->exclude()],
        'variable' => ['required', $rule],
        'children' => ['required', FluentRule::array()->children(['a' => FluentRule::string()])],
        'each' => ['required', FluentRule::array()->each(['a' => FluentRule::string()])],
        'secondNested' => ['required', FluentRule::field(), FluentRule::array()->each(['a' => FluentRule::string()])],
        'firstNested' => ['required', FluentRule::array()->each(['a' => FluentRule::string()])->required(), FluentRule::field()],
        'addedEach' => ['required', FluentRule::array()->addEachRule('a', FluentRule::string())],
        'mergedEach' => ['required', FluentRule::array()->mergeEachRules(['a' => FluentRule::string()])],
        'mergedChildren' => ['required', 'array', FluentRule::field()->mergeChildRules(['a' => FluentRule::string()])],
        'fieldChildren' => ['required', 'array', FluentRule::field()->children(['a' => FluentRule::string()])],
        'fieldAddedChild' => ['required', 'array', FluentRule::field()->addChildRule('a', FluentRule::string())],
        'plainArray' => ['required', FluentRule::array()],
    ])->validate($data);

    assertType('array{excludeIf?: mixed, exclude?: mixed, variable?: mixed, children?: array<mixed>, each?: array<mixed>, secondNested?: array<mixed>, firstNested?: array<mixed>, addedEach?: array<mixed>, mergedEach?: array<mixed>, mergedChildren?: mixed, fieldChildren?: mixed, fieldAddedChild?: mixed, plainArray: array<mixed>}', $validated);
}

/**
 * A rule object in a list only narrows the value, unless it is one of
 * Laravel's presence rules, which can leave the key out.
 *
 * @param  array<string, mixed>  $data
 */
function ruleSetFromRuleObjectLists(array $data, bool $flag): void
{
    $validated = RuleSet::from([
        'in' => ['required', Rule::in(['a', 'b'])],
        'typedIn' => ['required', 'string', Rule::in(['a'])],
        'password' => ['required', 'string', Password::default()],
        'closure' => ['required', 'string', static fn (string $attribute, mixed $value, \Closure $fail): null => null],
        'excludeIf' => ['required', 'string', Rule::excludeIf($flag)],
        'requiredIf' => [Rule::requiredIf($flag), 'string'],
        'subclassedExclude' => ['required', 'string', new AppExcludeIf($flag)],
    ])->validate($data);

    assertType('array{in: mixed, typedIn: non-empty-string, password: non-empty-string, closure: non-empty-string, excludeIf?: non-empty-string, requiredIf?: string, subclassedExclude?: non-empty-string}', $validated);
}

final class StringRuleConstants
{
    public const string RULE = 'required|string';
}

final class AppExcludeIf extends ExcludeIf {}

enum RuleSetFromRole: string
{
    case Owner = 'owner';
}

function ruleSetFromKeepsShapeThroughModifiers(): void
{
    $ruleSet = RuleSet::from(['name' => FluentRule::string()->required()])->failOnUnknownFields();

    assertType('SanderMuller\FluentValidation\RuleSet<array{name: non-empty-string}>', $ruleSet);
}

/**
 * @param  array<string, mixed>  $data
 * @param  array<string, mixed>  $rules
 */
function ruleSetFromFallsBackToDefault(array $data, array $rules, string $key): void
{
    assertType('array<string, mixed>', RuleSet::from(['user.name' => FluentRule::string()->required()])->validate($data));
    assertType('array<string, mixed>', RuleSet::from(['items.*' => FluentRule::string()->required()])->validate($data));
    assertType('array<string, mixed>', RuleSet::from(['12' => FluentRule::string()->required()])->validate($data));
    assertType('array<string, mixed>', RuleSet::from([$key => FluentRule::string()->required()])->validate($data));
    assertType('array<string, mixed>', RuleSet::from([...$rules, 'name' => FluentRule::string()])->validate($data));
    assertType('array<string, mixed>', RuleSet::from($rules)->validate($data));
}

final class StringRuleHolder
{
    public StringRule $rule;
}

/**
 * @param  array<string, mixed>  $data
 */
function ruleSetFromFiles(array $data): void
{
    $validated = RuleSet::from([
        'attachment' => FluentRule::file()->required()->mimes('pdf')->extensions('pdf')->mimetypes('application/pdf')->max('5mb'),
        'photo' => FluentRule::image()->required()->allowSvg()->maxWidth(100)->ratio(1.5),
        'optional' => FluentRule::file()->nullable(),
    ])->validate($data);

    assertType('array{attachment: Illuminate\Http\UploadedFile, photo: Illuminate\Http\UploadedFile, optional?: Illuminate\Http\UploadedFile|string|null}', $validated);
}

/**
 * `date_format` accepts an int or float when the format prints a number, as
 * `Y` does. Without a format, `date` also accepts a `DateTimeInterface`.
 *
 * @param  array<string, mixed>  $data
 */
function ruleSetFromDates(array $data, string $format): void
{
    $validated = RuleSet::from([
        'day' => FluentRule::date()->required()->format('d-m-Y')->afterToday()->betweenOrEqual('today', 'tomorrow'),
        'optional' => FluentRule::date()->nullable()->format('d-m-Y'),
        'year' => FluentRule::date()->required()->format('Y'),
        'compact' => FluentRule::date()->format('Ymd')->nullable(),
        'dotted' => FluentRule::date()->required()->format('j.n'),
        'unknownFormat' => FluentRule::date()->required()->format($format),
        'withoutFormat' => FluentRule::date()->required()->before('today'),
    ])->validate($data);

    assertType('array{day: non-empty-string, optional?: string|null, year: float|int|string, compact?: float|int|string|null, dotted: float|int|string, unknownFormat: float|int|string, withoutFormat: mixed}', $validated);
}

/**
 * @param  array<string, mixed>  $data
 */
function ruleSetFromArrays(array $data): void
{
    $validated = RuleSet::from([
        'plain' => FluentRule::array()->required()->max(3)->contains('a'),
        'list' => FluentRule::list()->required(),
        'listHop' => FluentRule::array()->required()->list()->requiredArrayKeys('a'),
        'optional' => FluentRule::array()->nullable(),
        'children' => FluentRule::array()->children(['a' => FluentRule::string()]),
    ])->validate($data);

    assertType('array{plain: array<mixed>, list: array<mixed>, listHop: array<mixed>, optional?: array<mixed>|string|null, children?: array{a?: string}}', $validated);
}

/**
 * @param  array<string, mixed>  $data
 */
function ruleSetFromEach(array $data, FluentSchema $rules): void
{
    $validated = RuleSet::from([
        'items' => $rules->array()->required()->max(10)->each([
            'id' => $rules->integer(strict: true)->required(),
            'note' => FluentRule::string()->nullable(),
        ]),
        'optional' => FluentRule::array()->sometimes()->each(['id' => FluentRule::integer(strict: true)->required()]),
        'scalars' => FluentRule::array()->required()->each(FluentRule::string()->required()),
        'blankScalars' => FluentRule::array()->required()->each(FluentRule::integer(strict: true)),
        'nested' => FluentRule::array()->required()->each([
            'tags' => FluentRule::array()->required()->each(['name' => FluentRule::string()->required()]),
        ]),
        'nestedList' => FluentRule::array()->required()->each(FluentRule::array()->required()->each(FluentRule::string()->required())),
        'plainChild' => FluentRule::list()->required()->each(['id' => 'required|string']),
        'lastWins' => FluentRule::array()->required()->each(FluentRule::integer())->each(FluentRule::string()->required()),
    ])->validate($data);

    assertType('array{items: array<array{id: int, note?: string|null}>, optional?: array<array{id: int}>|string, scalars: array<non-empty-string>, blankScalars: array<int|string>, nested: array<array{tags: array<array{name: non-empty-string}>}>, nestedList: array<array<non-empty-string>>, plainChild: array<array{id: non-empty-string}>, lastWins: array<non-empty-string>}', $validated);
}

/**
 * An array whose items all lack their optional keys disappears from
 * `validated()`, `required()` or not. When every nested rule can be excluded,
 * the raw items can come back.
 *
 * @param  array<string, mixed>  $data
 */
function ruleSetFromEachWithoutCertainItems(array $data, StringRuleHolder $holder, bool $flag): void
{
    $validated = RuleSet::from([
        'optionalChild' => FluentRule::array()->required()->each(['note' => FluentRule::string()]),
        'nestedOptional' => FluentRule::array()->required()->each(FluentRule::array()->each(['note' => FluentRule::string()])),
        'excludable' => FluentRule::array()->required()->each(['id' => FluentRule::integer()->required()->excludeIf($flag)]),
        'excludableItem' => FluentRule::array()->required()->each(FluentRule::string()->required()->excludeIf($flag)),
        'oneExcludable' => FluentRule::array()->required()->each([
            'id' => FluentRule::integer(strict: true)->required(),
            'note' => FluentRule::string()->required()->excludeIf($flag),
        ]),
        'unreadableItem' => FluentRule::array()->required()->each($holder->rule),
        'dottedChild' => FluentRule::array()->required()->each(['a.b' => FluentRule::string()->required()]),
        'empty' => FluentRule::array()->required()->each([]),
        'extended' => FluentRule::array()->required()->each(['id' => FluentRule::integer()->required()])->addEachRule('x', FluentRule::string()),
    ])->validate($data);

    assertType('array{optionalChild?: array<array{note?: string}>, nestedOptional?: array<array<array{note?: string}>|string>, excludable?: array<mixed>, excludableItem?: array<mixed>, oneExcludable: array<array{id: int, note?: non-empty-string}>, unreadableItem?: array<mixed>, dottedChild?: array<mixed>, empty?: array<mixed>, extended: array<array{id: float|int|numeric-string, x?: string}>}', $validated);
}

/**
 * A certain child makes the input fail without its array, so the array's key
 * is certain without `required()`. When every child can be absent, the array
 * can disappear, `required()` or not.
 *
 * @param  array<string, mixed>  $data
 * @param  array<string, StringRule>  $children
 * @param  array{array<string, StringRule>}  $spread
 */
function ruleSetFromChildren(array $data, FluentSchema $rules, array $children, array $spread, bool $flag): void
{
    $id = FluentRule::integer(strict: true)->required();

    $validated = RuleSet::from([
        'certain' => $rules->array()->nullable()->children(['id' => $rules->integer(strict: true)->required(), 'note' => FluentRule::string()]),
        'optional' => FluentRule::array()->required()->children(['note' => FluentRule::string()]),
        'nullable' => FluentRule::array()->nullable()->children(['note' => FluentRule::string()]),
        'requiredNullable' => FluentRule::array()->required()->nullable()->children(['note' => FluentRule::string()]),
        'conditional' => FluentRule::array()->sometimes()->children(['id' => FluentRule::integer(strict: true)->required()]),
        'nested' => FluentRule::array()->children(['in' => FluentRule::array()->children(['id' => FluentRule::integer(strict: true)->required()])]),
        'inEach' => FluentRule::array()->required()->each(['in' => FluentRule::array()->children(['id' => FluentRule::integer(strict: true)->required()])]),
        'lastWins' => FluentRule::array()->children(['a' => FluentRule::string()->required()])->children(['b' => FluentRule::string()->required()]),
    ])->validate($data);

    assertType('array{certain: array{id: int, note?: string}, optional?: array{note?: string}, nullable?: array{note?: string}|null, requiredNullable?: array{note?: string}, conditional?: array{id: int}, nested: array{in: array{id: int}}, inEach: array<array{in: array{id: int}}>, lastWins: array{b: non-empty-string}}', $validated);

    $raw = RuleSet::from([
        'keys' => FluentRule::array(['id', 'x'])->children(['id' => FluentRule::integer(strict: true)->required()]),
        'optionalKeys' => FluentRule::array(['id', 'x'])->required()->children(['id' => FluentRule::integer(strict: true)]),
        'withEach' => FluentRule::array()->each(['a' => FluentRule::string()])->children(['id' => FluentRule::integer(strict: true)->required()]),
        'excludable' => FluentRule::array()->required()->children(['id' => FluentRule::integer()->required()->excludeIf($flag)]),
        'dotted' => FluentRule::array()->required()->children(['a.b' => FluentRule::string()->required()]),
        'variable' => FluentRule::array()->required()->children($children),
        'variableRule' => FluentRule::array()->required()->children(['id' => $id]),
        'empty' => FluentRule::array()->required()->children([]),
        'spread' => FluentRule::array()->required()->children(...$spread),
        'dropped' => FluentRule::array()->children(['id' => FluentRule::integer()->required()])->withoutEachRules(),
        'droppedOptional' => FluentRule::array()->required()->children(['note' => FluentRule::string()])->withoutEachRules(),
        'field' => FluentRule::field()->required()->children(['id' => FluentRule::integer()]),
    ])->validate($data);

    assertType('array{keys: array<mixed>, optionalKeys?: array<mixed>, withEach: array<mixed>, excludable?: array<mixed>, dotted?: array<mixed>, variable?: array<mixed>, variableRule?: array<mixed>, empty?: array<mixed>, spread?: mixed, dropped?: mixed, droppedOptional: mixed, field: mixed}', $raw);
}

/**
 * Next to an exact `array` or `list` rule, Laravel rebuilds the value of a
 * `field()` from its child rules, as it does for `array()`.
 *
 * @param  array<string, mixed>  $data
 */
function ruleSetFromFieldWithChildren(array $data): void
{
    $validated = RuleSet::from([
        'certain' => FluentRule::field()->rule('array')->children(['a' => FluentRule::string()->required()]),
        'optional' => FluentRule::field()->required()->rule('array')->children(['a' => FluentRule::string()]),
        'ruleLast' => FluentRule::field()->required()->children(['a' => FluentRule::string()])->rule('list'),
        'inArray' => FluentRule::field()->required()->rule(['array'])->children(['a' => FluentRule::string()]),
        'object' => FluentRule::field()->required()->rule(Rule::array())->children(['a' => FluentRule::string()]),
        'nullable' => FluentRule::field()->nullable()->rule('array')->children(['a' => FluentRule::string()]),
        'added' => FluentRule::field()->required()->rule('array')->addChildRule('a', FluentRule::string()),
        'merged' => FluentRule::field()->required()->rule('array')->mergeChildRules(['a' => FluentRule::string()]),
        'nested' => FluentRule::array()->required()->each(['in' => FluentRule::field()->required()->rule('array')->children(['a' => FluentRule::string()])]),
        'withKeys' => FluentRule::field()->required()->rule('array:a,b')->children(['a' => FluentRule::string()]),
        'keysInArray' => FluentRule::field()->required()->rule(['array', 'a'])->children(['a' => FluentRule::string()]),
        'otherCase' => FluentRule::field()->required()->rule('ARRAY')->children(['a' => FluentRule::string()]),
        'otherRule' => FluentRule::field()->required()->rule('min:1')->children(['a' => FluentRule::string()]),
        'noChildren' => FluentRule::field()->required()->rule('array'),
    ])->validate($data);

    assertType('array{certain: array{a: non-empty-string}, optional?: array{a?: string}, ruleLast?: array{a?: string}, inArray?: array{a?: string}, object?: array<mixed>, nullable?: array{a?: string}|null, added?: mixed, merged?: mixed, nested?: array<array{in?: array{a?: string}}>, withKeys: mixed, keysInArray: mixed, otherCase: mixed, otherRule: mixed, noChildren: mixed}', $validated);
}

/**
 * @param  array<string, mixed>  $data
 * @param  array<string, StringRule>  $more
 * @param  array{string, StringRule}  $spread
 */
function ruleSetFromExtendedEach(array $data, array $more, array $spread, string $key): void
{
    $validated = RuleSet::from([
        'added' => FluentRule::array()->required()->addEachRule('id', FluentRule::integer(strict: true)->required()),
        'named' => FluentRule::array()->required()->addEachRule(rule: FluentRule::integer(strict: true)->required(), key: 'id'),
        'merged' => FluentRule::array()->required()->each(['id' => FluentRule::string(), 'a' => FluentRule::string()->required()])
            ->mergeEachRules(['id' => FluentRule::integer(strict: true)->required()]),
        'replaced' => FluentRule::array()->required()->addEachRule('a', FluentRule::string())->each(['id' => FluentRule::integer(strict: true)->required()]),
        'optional' => FluentRule::array()->required()->each(['id' => FluentRule::integer(strict: true)->required()])->mergeEachRules(['id' => FluentRule::integer(strict: true)]),
        'variable' => FluentRule::array()->required()->each(['id' => FluentRule::integer()->required()])->mergeEachRules($more),
        'variableKey' => FluentRule::array()->required()->each(['id' => FluentRule::integer()->required()])->addEachRule($key, FluentRule::string()),
        'afterSingle' => FluentRule::array()->required()->each(FluentRule::string()->required())->mergeEachRules(['id' => FluentRule::integer()->required()]),
        'spread' => FluentRule::array()->required()->each(['id' => FluentRule::integer()->required()])->addEachRule(...$spread),
    ])->validate($data);

    assertType('array{added: array<array{id: int}>, named: array<array{id: int}>, merged: array<array{id: int, a: non-empty-string}>, replaced: array<array{id: int}>, optional?: array<array{id?: int|string}>, variable?: array<mixed>, variableKey?: array<mixed>, afterSingle?: array<mixed>, spread?: mixed}', $validated);
}

/**
 * Laravel splits a date format on commas and accepts any part, so `Y` lets an
 * int through here.
 *
 * @param  array<string, mixed>  $data
 */
function ruleSetFromDatesWithSeveralFormats(array $data, bool $flag): void
{
    $validated = RuleSet::from([
        'comma' => FluentRule::date()->required()->format('d-m-Y,Y'),
        'commaWithoutNumber' => FluentRule::date()->required()->format('D, d M Y'),
        'quoted' => FluentRule::date()->required()->format('"Y"'),
        'either' => FluentRule::date()->required()->format($flag ? 'd-m-Y' : 'Y'),
    ])->validate($data);

    assertType('array{comma: float|int|string, commaWithoutNumber: non-empty-string, quoted: float|int|string, either: float|int|string}', $validated);
}

/**
 * Laravel keeps the raw items of an array with allowed keys, so an item can be
 * something its `each()` rules do not describe.
 *
 * @param  array<string, mixed>  $data
 * @param  list<string>  $keys
 * @param  array{list<string>}  $arrayArguments
 * @param  array{array<string, StringRule>}  $eachArguments
 */
function ruleSetFromRawArrays(array $data, FluentSchema $rules, array $keys, array $arrayArguments, array $eachArguments): void
{
    $validated = RuleSet::from([
        'keys' => FluentRule::array(['a', 'b'])->required()->each(['n' => FluentRule::string()]),
        'certain' => $rules->array(['a'])->required()->each(['id' => FluentRule::integer()->required()]),
        'named' => FluentRule::array(label: 'Items', keys: $keys)->required()->each(['id' => FluentRule::integer()->required()]),
        'spreadKeys' => FluentRule::array(...$arrayArguments)->required()->each(['id' => FluentRule::integer()->required()]),
        'arrayable' => FluentRule::array(new AllowedKeys())->required()->each(['id' => FluentRule::integer()->required()]),
        'noKeys' => FluentRule::array([], 'Items')->required()->each(['id' => FluentRule::integer(strict: true)->required()]),
        'nullKeys' => FluentRule::array(null)->required()->each(['id' => FluentRule::integer(strict: true)->required()]),
        'spreadEach' => FluentRule::array()->required()->each(...$eachArguments),
    ])->validate($data);

    assertType('array{keys?: array<mixed>, certain: array<mixed>, named: array<mixed>, spreadKeys: array<mixed>, arrayable: array<mixed>, noKeys: array<array{id: int}>, nullKeys: array<array{id: int}>, spreadEach?: mixed}', $validated);
}

/**
 * @param  array<string, mixed>  $data
 */
function ruleSetFromStringFormats(array $data, FluentSchema $rules): void
{
    $validated = RuleSet::from([
        'email' => FluentRule::email()->required()->rfcCompliant()->strict()->validateMxRecord()->preventSpoofing()->withNativeValidation()->max(255),
        'password' => FluentRule::password(8)->required()->letters()->mixedCase()->numbers()->symbols()->uncompromised()->confirmed(),
        'url' => FluentRule::url()->required(),
        'uuid' => $rules->uuid()->required(),
        'regex' => FluentRule::regex('/^a/')->required(),
        'at' => FluentRule::dateTime()->required()->after('today'),
        'otherFormat' => FluentRule::dateTime()->required()->format('Y'),
        'optional' => FluentRule::email()->nullable(),
    ])->validate($data);

    assertType('array{email: non-empty-string, password: non-empty-string, url: non-empty-string, uuid: non-empty-string, regex: non-empty-string, at: non-empty-string, otherFormat: mixed, optional?: string|null}', $validated);
}

/**
 * `accepted` and `declined` reject an absent or null value themselves.
 * `acceptedIf()` replaces `accepted`, and then any value can pass.
 *
 * @param  array<string, mixed>  $data
 */
function ruleSetFromAccepted(array $data): void
{
    $validated = RuleSet::from([
        'terms' => FluentRule::accepted()->nullable(),
        'tracking' => FluentRule::declined(),
        'sometimes' => FluentRule::accepted()->sometimes(),
        'acceptedIf' => FluentRule::accepted()->acceptedIf('terms', '1'),
        'declinedIf' => FluentRule::declined()->declinedIf('terms', '1')->required(),
    ])->validate($data);

    assertType("array{terms: 1|'1'|'on'|'true'|'yes'|true, tracking: 0|'0'|'false'|'no'|'off'|false, sometimes?: 1|'1'|'on'|'true'|'yes'|true, acceptedIf?: mixed, declinedIf: mixed}", $validated);
}

/**
 * Laravel passes the raw value to `tryFrom()`, which converts a scalar to the
 * backing type.
 *
 * @param  array<string, mixed>  $data
 * @param  class-string<\BackedEnum>  $unknown
 */
function ruleSetFromEnums(array $data, FluentSchema $rules, string $unknown, bool $flag): void
{
    $validated = RuleSet::from([
        'word' => FluentRule::enum(WordEnum::class)->required(),
        'schema' => $rules->enum(label: 'Word', type: WordEnum::class)->required(),
        'digit' => FluentRule::enum(DigitStringEnum::class)->required(),
        'empty' => FluentRule::enum(EmptyValueEnum::class)->required(),
        'int' => FluentRule::enum(IntEnum::class)->required(),
        'flag' => FluentRule::enum(FlagEnum::class)->required(),
        'optional' => FluentRule::enum(WordEnum::class)->nullable(),
        'optionalInt' => FluentRule::enum(IntEnum::class),
        'unknown' => FluentRule::enum($unknown)->required(),
        'either' => FluentRule::enum($flag ? WordEnum::class : IntEnum::class)->required(),
        'constraint' => FluentRule::string()->enum(WordEnum::class)->required(),
    ])->validate($data);

    assertType("array{word: 'draft'|'published', schema: 'draft'|'published', digit: ''|'0'|'1'|'x'|bool|float|int, empty: ''|'y', int: 2|5|float|numeric-string, flag: 0|1|bool|float|numeric-string, optional?: string|null, optionalInt?: 2|5|float|string, unknown: mixed, either: mixed, constraint: non-empty-string}", $validated);
}

/**
 * The plain `integer` rule accepts `true`, unless `numeric` or `strict` rejects
 * it.
 *
 * @param  array<string, mixed>  $data
 */
function ruleSetFromPlainIntegers(array $data): void
{
    $validated = RuleSet::from([
        'integer' => 'required|integer',
        'int' => ['required', 'int'],
        'numeric' => 'required|numeric|integer',
        'strict' => 'required|integer:strict',
        'optional' => 'integer',
    ])->validate($data);

    assertType('array{integer: float|int|numeric-string|true, int: float|int|numeric-string|true, numeric: float|int|numeric-string, strict: int, optional?: float|int|string|true}', $validated);
}
