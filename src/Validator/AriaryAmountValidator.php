<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntlBundle\Validator;

use Mdgascar\MalagasyIntlBundle\AriaryFormatSettings;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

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
        $amount = $this->settings->tryParse($value);
        if ($amount !== null && ($constraint->sign === AllowedSign::Any || !str_starts_with($amount->digits, self::MINUS))) {
            return;
        }
        $this->context->buildViolation($constraint->message)
            ->setCode(AriaryAmount::INVALID_ERROR)
            ->addViolation();
    }
}
