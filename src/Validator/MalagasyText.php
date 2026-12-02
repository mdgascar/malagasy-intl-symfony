<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntlBundle\Validator;

use Mdgascar\MalagasyIntl\ReadableText;
use Symfony\Component\Validator\Constraint;

/**
 * The value is text the core can read as number words, an ordinal, a date, a time or a date and
 * time, in digits or in Malagasy words. `null` and `''` pass: add `NotBlank` to require a value.
 *
 * Example: `#[MalagasyText(ReadableText::Date)] public ?string $day = null;`
 */
#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
final class MalagasyText extends Constraint
{
    public const string INVALID_ERROR = 'b6c2f0a1-3d4e-4f58-9a7b-2e1c8d5f6a43';

    public const array MESSAGES = [
        'mg_words' => 'This value is not a number written in Malagasy words.',
        'mg_ordinal' => 'This value is not an ordinal written in Malagasy words.',
        'mg_date' => 'This value is not a valid date.',
        'mg_time' => 'This value is not a valid time.',
        'mg_datetime' => 'This value is not a valid date and time.',
    ];

    protected const array ERROR_NAMES = [self::INVALID_ERROR => 'INVALID_MALAGASY_TEXT_ERROR'];

    public string $message;

    /**
     * @param list<string>|null $groups
     */
    public function __construct(
        public ReadableText $kind,
        ?string $message = null,
        ?array $groups = null,
        mixed $payload = null,
    ) {
        parent::__construct(null, $groups, $payload);
        $this->message = $message ?? self::MESSAGES[$kind->value];
    }
}
