<?php

declare(strict_types=1);

/**
 * Copyright (c) 2026-2027 Andreas Möller
 *
 * For the full copyright and license information, please view
 * the LICENSE.md file that was distributed with this source code.
 *
 * @see https://github.com/ergebnis/json-parser
 */

namespace Ergebnis\Json\Parser;

final class InvalidIndentSize extends \InvalidArgumentException implements Exception
{
    public static function notGreaterThanZero(int $value): self
    {
        return new self(\sprintf(
            'Indent size %d must be greater than 0.',
            $value,
        ));
    }
}
