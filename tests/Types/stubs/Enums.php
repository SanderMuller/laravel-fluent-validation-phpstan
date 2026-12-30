<?php declare(strict_types=1);

namespace SanderMuller\LaravelFluentValidationPhpstan\Tests\Types\stubs;

enum WordEnum: string
{
    case Draft = 'draft';
    case Published = 'published';
}

enum DigitStringEnum: string
{
    case Zero = '0';
    case One = '1';
    case Letter = 'x';
    case None = '';
}

enum IntEnum: int
{
    case Two = 2;
    case Five = 5;
}

enum FlagEnum: int
{
    case Off = 0;
    case On = 1;
}

enum EmptyValueEnum: string
{
    case None = '';
    case Yes = 'y';
}
