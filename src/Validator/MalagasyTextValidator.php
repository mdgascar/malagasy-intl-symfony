<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntlBundle\Validator;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

/**
 * Checks a `MalagasyText` constraint.
 */
final class MalagasyTextValidator extends ConstraintValidator
{
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof MalagasyText) {
            throw new UnexpectedTypeException($constraint, MalagasyText::class);
        }
        if ($value === null || $value === '' || $constraint->kind->isReadable($value)) {
            return;
        }
        $this->context->buildViolation($constraint->message)
            ->setCode(MalagasyText::INVALID_ERROR)
            ->addViolation();
    }
}
