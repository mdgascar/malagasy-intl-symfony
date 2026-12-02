<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntlBundle\Validator;

use Mdgascar\MalagasyIntl\PhoneNumber\PhoneLineType;
use Mdgascar\MalagasyIntl\PhoneNumber\PhoneNumber;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

/**
 * Checks a `MalagasyPhone` constraint.
 */
final class MalagasyPhoneValidator extends ConstraintValidator
{
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof MalagasyPhone) {
            throw new UnexpectedTypeException($constraint, MalagasyPhone::class);
        }
        if ($value === null || $value === '') {
            return;
        }
        $phone = $value instanceof PhoneNumber ? $value : PhoneNumber::tryParse($value);
        if ($phone !== null && self::isOfType($phone, $constraint->type)) {
            return;
        }
        $this->context->buildViolation($constraint->messageFor($constraint->type))
            ->setCode($phone === null ? MalagasyPhone::INVALID_ERROR : MalagasyPhone::WRONG_TYPE_ERROR)
            ->addViolation();
    }

    private static function isOfType(PhoneNumber $phone, ?PhoneLineType $type): bool
    {
        return $type === null || $phone->type === $type;
    }
}
