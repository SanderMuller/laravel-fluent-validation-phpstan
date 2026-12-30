<?php declare(strict_types=1);

namespace SanderMuller\LaravelFluentValidationPhpstan\Tests\Types\stubs;

use function PHPStan\Testing\assertType;

function safeWithoutGeneric(SafeRequest $request): void
{
    assertType('SanderMuller\FluentValidation\ValidatedInput', $request->safe());
}
