<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntlBundle\Validator;

use Mdgascar\MalagasyIntlBundle\AriaryFormatSettings;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

final class AriaryAmountValidator extends ConstraintValidator
{
    public function __construct(
        private readonly AriaryFormatSettings $settings,
    ) {}

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof AriaryAmount) {
            throw new UnexpectedTypeException($constraint, AriaryAmount::class);
        }
        if ($value === null || $value === '' || $this->settings->tryParse($value) !== null) {
            return;
        }
        $this->context->buildViolation($constraint->message)
            ->setCode(AriaryAmount::INVALID_ERROR)
            ->addViolation();
    }
}
