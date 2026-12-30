<?php declare(strict_types=1);

namespace SanderMuller\LaravelFluentValidationPhpstan\Types;

use DateTimeImmutable;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;

/**
 * Classifies the argument of a `date()->format(...)` hop.
 *
 * `date_format` also accepts an int or float whose string form matches, so a
 * format that prints a number, such as `Y` or `Ymd`, lets one through. A format
 * that is not one certain string reads the same way.
 */
final readonly class DateFormatClassifier
{
    private const string SAMPLE_DATE = '2024-01-02 03:04:05';

    public function __construct(private CallArguments $arguments) {}

    public function classify(MethodCall $hop, Scope $scope): ModifierEffect
    {
        $format = $this->arguments->value($hop, 'format', 0);
        $formats = $format instanceof Expr ? $scope->getType($format)->getConstantStrings() : [];

        if (count($formats) !== 1) {
            return ModifierEffect::NumericDateFormat;
        }

        $printed = (new DateTimeImmutable(self::SAMPLE_DATE))->format($formats[0]->getValue());

        return is_numeric($printed) ? ModifierEffect::NumericDateFormat : ModifierEffect::DateFormat;
    }
}
