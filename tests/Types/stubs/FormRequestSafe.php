<?php declare(strict_types=1);

namespace SanderMuller\LaravelFluentValidationPhpstan\Tests\Types\stubs;

use Illuminate\Foundation\Http\FormRequest;
use SanderMuller\FluentValidation\FluentSchema;
use SanderMuller\FluentValidation\HasFluentRules;
use SanderMuller\FluentValidation\ValidatedInput;

use function PHPStan\Testing\assertType;

final class SafeRequest extends FormRequest
{
    use HasFluentRules;

    public function schema(FluentSchema $rules): array
    {
        return ['limit' => $rules->numeric()->nullable()];
    }

    public function handle(): void
    {
        assertType('SanderMuller\FluentValidation\ValidatedInput<array{limit?: float|int|string|null}>', $this->safe());
    }
}

final class SafeOverrideRequest extends FormRequest
{
    use HasFluentRules;

    public function schema(FluentSchema $rules): array
    {
        return ['limit' => $rules->numeric()->required()];
    }

    public function safe(?array $keys = null): ValidatedInput
    {
        return new ValidatedInput(['limit' => 'changed']);
    }
}

class SafeNonFinalRequest extends FormRequest
{
    use HasFluentRules;

    public function schema(FluentSchema $rules): array
    {
        return ['limit' => $rules->numeric()->required()];
    }
}

final class SafePlainRequest extends FormRequest {}

final class SafeOtherRequest extends FormRequest
{
    use HasFluentRules;

    public function schema(FluentSchema $rules): array
    {
        return ['name' => $rules->string()->required()];
    }
}

/**
 * @param  list<string>|null  $keys
 */
function safeRequests(
    SafeRequest $request,
    SafeOverrideRequest $override,
    SafeNonFinalRequest $nonFinal,
    SafePlainRequest $plain,
    ?array $keys,
    SafeRequest|SafeOtherRequest $union,
): void {
    assertType('SanderMuller\FluentValidation\ValidatedInput<array{limit?: float|int|string|null}>', $request->safe());
    assertType('SanderMuller\FluentValidation\ValidatedInput<array{limit?: float|int|string|null}>', $request->safe(null));
    assertType('SanderMuller\FluentValidation\ValidatedInput<array{limit?: float|int|string|null}>', $request->safe(keys: null));
    assertType('array{limit?: float|int|string|null}', $request->safe()->all());
    assertType('array<string, mixed>', $request->safe(['limit']));
    assertType('array<string, mixed>|SanderMuller\FluentValidation\ValidatedInput', $request->safe($keys));
    assertType('SanderMuller\FluentValidation\ValidatedInput', $override->safe());
    assertType('SanderMuller\FluentValidation\ValidatedInput', $nonFinal->safe());
    assertType('Illuminate\Support\ValidatedInput', $plain->safe());
    assertType('SanderMuller\FluentValidation\ValidatedInput', $union->safe());
}
