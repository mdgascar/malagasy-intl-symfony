<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntlBundle\Validator;

use Mdgascar\MalagasyIntlBundle\AriaryFormatSettings;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

/**
 * Checks an `AriaryAmount` constraint with the app's `AriaryFormatSettings`.
 */
final class AriaryAmountValidator extends ConstraintValidator
{
    private const string MINUS = '-';

    public function __construct(
        private readonly AriaryFormatSettings $settings,
    ) {}

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof AriaryAmount) {
            throw new UnexpectedTypeException($constraint, AriaryAmount::class);
        }
        if ($value === null || $value === '') {
            return;
        }
        if ($this->isAccepted($value, $constraint->sign)) {
            return;
        }
        $this->context->buildViolation($constraint->message)
            ->setCode(AriaryAmount::INVALID_ERROR)
            ->addViolation();
    }

    private function isAccepted(mixed $value, AllowedSign $sign): bool
    {
        $amount = $this->settings->tryParse($value);

        return $amount !== null && ($sign === AllowedSign::Any || !str_starts_with($amount->digits, self::MINUS));
    }
}
