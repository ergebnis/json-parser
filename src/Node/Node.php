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

use Ergebnis\Json\Parser\CyclicNodeDetected;

/**
 * @see https://datatracker.ietf.org/doc/html/rfc8259#section-3
 */
interface Node
{
    /**
     * @throws CyclicNodeDetected
     */
    public function equals(self $other): bool;
}
