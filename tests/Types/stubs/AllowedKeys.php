<?php declare(strict_types=1);

namespace SanderMuller\LaravelFluentValidationPhpstan\Tests\Types\stubs;

use Illuminate\Contracts\Support\Arrayable;

/**
 * @implements Arrayable<int, string>
 */
final class AllowedKeys implements Arrayable
{
    public function toArray(): array
    {
        return ['a', 'b'];
    }
}
