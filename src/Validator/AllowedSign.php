<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntlBundle\Validator;

/**
 * Which amounts the Ariary validation accepts: from 0 up (the default, for prices and payments),
 * or negatives too (refunds, balances).
 *
 * Example: `new AriaryAmount(sign: AllowedSign::Any)` also accepts `-1 500 Ar`.
 */
enum AllowedSign
{
    /** 0 and up: `-1 500 Ar` fails. */
    case NotNegative;

    /** Any amount, negatives included. */
    case Any;
}
