<?php

declare(strict_types=1);

/**
 * Copyright (c) 2026 Andreas Möller
 *
 * For the full copyright and license information, please view
 * the LICENSE.md file that was distributed with this source code.
 *
 * @see https://github.com/ergebnis/json-parser
 */

namespace Ergebnis\Json\Parser\Node;

/**
 * @see https://datatracker.ietf.org/doc/html/rfc8259#section-3
 */
final class NullNode implements Node
{
    private function __construct()
    {
    }

    public static function create(): self
    {
        return new self();
    }

    public function equals(Node $other): bool
    {
        return $other instanceof self;
    }
}
