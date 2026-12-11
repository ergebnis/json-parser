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

namespace Ergebnis\Json\Parser\Test\Unit\Node;

use Ergebnis\Json\Parser\Node;
use Ergebnis\Json\Parser\Test;
use PHPUnit\Framework;

/**
 * @covers \Ergebnis\Json\Parser\Node\BooleanNode
 *
 * @uses \Ergebnis\Json\Parser\Node\NullNode
 */
final class BooleanNodeTest extends Framework\TestCase
{
    use Test\Util\Helper;

    /**
     * @dataProvider provideValue
     */
    public function testFromBoolReturnsBooleanNode(bool $value): void
    {
        $node = Node\BooleanNode::fromBool($value);

        self::assertSame($value, $node->toBool());
    }

    /**
     * @return \Generator<string, array{0: bool}>
     */
    public static function provideValue(): iterable
    {
        $values = [
            'false' => false,
            'true' => true,
        ];

        foreach ($values as $key => $value) {
            yield $key => [
                $value,
            ];
        }
    }

    public function testEqualsReturnsFalseWhenOtherIsNotBooleanNode(): void
    {
        $other = Node\NullNode::create();

        $node = Node\BooleanNode::fromBool(false);

        self::assertFalse($node->equals($other));
    }

    public function testEqualsReturnsFalseWhenValuesAreDifferent(): void
    {
        $other = Node\BooleanNode::fromBool(false);

        $node = Node\BooleanNode::fromBool(true);

        self::assertFalse($node->equals($other));
    }

    /**
     * @dataProvider \Ergebnis\DataProvider\BoolProvider::arbitrary
     */
    public function testEqualsReturnsTrueWhenValuesAreEqual(bool $value): void
    {
        $other = Node\BooleanNode::fromBool($value);

        $node = Node\BooleanNode::fromBool($value);

        self::assertTrue($node->equals($other));
    }
}
