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

use Ergebnis\Json\Parser\CyclicNodeDetected;
use Ergebnis\Json\Parser\MaximumDepth;
use Ergebnis\Json\Parser\Node;
use Ergebnis\Json\Parser\Parser;
use Ergebnis\Json\Parser\Raw;
use PHPUnit\Framework;

/**
 * @covers \Ergebnis\Json\Parser\Node\Equality
 *
 * @uses \Ergebnis\Json\Parser\CyclicNodeDetected
 * @uses \Ergebnis\Json\Parser\MaximumDepth
 * @uses \Ergebnis\Json\Parser\Node\ArrayNode
 * @uses \Ergebnis\Json\Parser\Node\BooleanNode
 * @uses \Ergebnis\Json\Parser\Node\NullNode
 * @uses \Ergebnis\Json\Parser\Node\NumberNode
 * @uses \Ergebnis\Json\Parser\Node\ObjectNode
 * @uses \Ergebnis\Json\Parser\Node\ObjectProperty
 * @uses \Ergebnis\Json\Parser\Node\StringNode
 * @uses \Ergebnis\Json\Parser\Parser
 * @uses \Ergebnis\Json\Parser\Raw
 */
final class EqualityTest extends Framework\TestCase
{
    public function testEqualsThrowsCyclicNodeDetectedWhenArrayNodeContainsItself(): void
    {
        $other = Node\ArrayNode::create(Node\ArrayNode::create(Node\ArrayNode::create()));

        $node = Node\ArrayNode::create();

        $node->addElement($node);

        $equality = Node\Equality::create();

        $this->expectException(CyclicNodeDetected::class);

        $equality->equals(
            $node,
            $other,
        );
    }

    public function testEqualsThrowsCyclicNodeDetectedWhenObjectNodeContainsItself(): void
    {
        $other = Node\ObjectNode::create(Node\ObjectProperty::create(
            Node\StringNode::fromString('foo'),
            Node\ObjectNode::create(Node\ObjectProperty::create(
                Node\StringNode::fromString('foo'),
                Node\ObjectNode::create(),
            )),
        ));

        $node = Node\ObjectNode::create();

        $node->addProperty(Node\ObjectProperty::create(
            Node\StringNode::fromString('foo'),
            $node,
        ));

        $equality = Node\Equality::create();

        $this->expectException(CyclicNodeDetected::class);

        $equality->equals(
            $node,
            $other,
        );
    }

    public function testEqualsThrowsCyclicNodeDetectedWhenOtherArrayNodeContainsItself(): void
    {
        $other = Node\ArrayNode::create();

        $other->addElement($other);

        $node = Node\ArrayNode::create(Node\ArrayNode::create(Node\ArrayNode::create()));

        $equality = Node\Equality::create();

        $this->expectException(CyclicNodeDetected::class);

        $equality->equals(
            $node,
            $other,
        );
    }

    public function testEqualsReturnsTrueWhenArrayNodeContainsSameArrayNodeTwice(): void
    {
        $element = Node\ArrayNode::create(Node\NullNode::create());

        $other = Node\ArrayNode::create(
            Node\ArrayNode::create(Node\NullNode::create()),
            Node\ArrayNode::create(Node\NullNode::create()),
        );

        $node = Node\ArrayNode::create(
            $element,
            $element,
        );

        $equality = Node\Equality::create();

        self::assertTrue($equality->equals($node, $other));
    }

    public function testEqualsReturnsTrueWhenObjectNodeContainsSameObjectNodeTwice(): void
    {
        $value = Node\ObjectNode::create();

        $other = Node\ObjectNode::create(
            Node\ObjectProperty::create(
                Node\StringNode::fromString('bar'),
                Node\ObjectNode::create(),
            ),
            Node\ObjectProperty::create(
                Node\StringNode::fromString('foo'),
                Node\ObjectNode::create(),
            ),
        );

        $node = Node\ObjectNode::create(
            Node\ObjectProperty::create(
                Node\StringNode::fromString('foo'),
                $value,
            ),
            Node\ObjectProperty::create(
                Node\StringNode::fromString('bar'),
                $value,
            ),
        );

        $equality = Node\Equality::create();

        self::assertTrue($equality->equals($node, $other));
    }

    /**
     * @dataProvider provideJsonAndUnequalJson
     */
    public function testEqualsReturnsFalseWhenValuesAreNotEqual(
        string $json,
        string $unequalJson
    ): void {
        $other = self::parse($unequalJson);

        $node = self::parse($json);

        $equality = Node\Equality::create();

        self::assertFalse($equality->equals($node, $other));
    }

    /**
     * @return \Generator<string, array{0: string, 1: string}>
     */
    public static function provideJsonAndUnequalJson(): iterable
    {
        $values = [
            'array-and-array-with-different-element' => [
                '[1]',
                '[2]',
            ],
            'array-and-array-with-different-nested-element' => [
                '[[1]]',
                '[[2]]',
            ],
            'array-and-array-with-elements-in-different-order' => [
                '[1, 2]',
                '[2, 1]',
            ],
            'array-and-array-with-more-elements' => [
                '[1]',
                '[1, 2]',
            ],
            'array-and-object' => [
                '[]',
                '{}',
            ],
            'false-and-true' => [
                'false',
                'true',
            ],
            'null-and-false' => [
                'null',
                'false',
            ],
            'number-and-string' => [
                '1',
                '"1"',
            ],
            'object-and-array' => [
                '{}',
                '[]',
            ],
            'object-and-object-with-different-duplicate-value' => [
                '{"a": 1, "a": 1}',
                '{"a": 1, "a": 2}',
            ],
            'object-and-object-with-different-duplicate-value-matching-later-value' => [
                '{"a": 1, "a": 3}',
                '{"a": 3, "a": 4}',
            ],
            'object-and-object-with-different-name' => [
                '{"a": 1}',
                '{"b": 1}',
            ],
            'object-and-object-with-different-nested-value' => [
                '{"a": [1]}',
                '{"a": [2]}',
            ],
            'object-and-object-with-different-value' => [
                '{"a": 1}',
                '{"a": 2}',
            ],
            'object-and-object-with-duplicate-name-instead-of-other-name' => [
                '{"a": 1, "a": 1}',
                '{"a": 1, "b": 1}',
            ],
            'object-and-object-with-more-properties' => [
                '{"a": 1}',
                '{"a": 1, "b": 2}',
            ],
        ];

        foreach ($values as $key => [$json, $unequalJson]) {
            yield $key => [
                $json,
                $unequalJson,
            ];
        }
    }

    /**
     * @dataProvider provideJsonAndEqualJson
     */
    public function testEqualsReturnsTrueWhenValuesAreEqual(
        string $json,
        string $equalJson
    ): void {
        $other = self::parse($equalJson);

        $node = self::parse($json);

        $equality = Node\Equality::create();

        self::assertTrue($equality->equals($node, $other));
    }

    /**
     * @return \Generator<string, array{0: string, 1: string}>
     */
    public static function provideJsonAndEqualJson(): iterable
    {
        $values = [
            'array-with-numbers-spelled-differently' => [
                '[1e2, 1.0]',
                '[100, 1]',
            ],
            'empty-array' => [
                '[]',
                '[ ]',
            ],
            'empty-object' => [
                '{}',
                '{ }',
            ],
            'false' => [
                'false',
                'false',
            ],
            'nested-arrays' => [
                '[[1, [2]], []]',
                '[[1, [2]], []]',
            ],
            'null' => [
                'null',
                'null',
            ],
            'number-spelled-differently' => [
                '1',
                '1.0',
            ],
            'object-with-arrays-as-duplicate-values-in-different-order' => [
                '{"a": [1], "a": [2]}',
                '{"a": [2], "a": [1]}',
            ],
            'object-with-duplicate-names-in-different-order' => [
                '{"a": 1, "a": 2}',
                '{"a": 2, "a": 1}',
            ],
            'object-with-escaped-name' => [
                '{"a": 1}',
                '{"a": 1}',
            ],
            'object-with-objects-as-duplicate-values-in-different-order' => [
                '{"a": {"x": 1}, "a": {"x": 2}}',
                '{"a": {"x": 2}, "a": {"x": 1}}',
            ],
            'object-with-objects-with-different-names-as-duplicate-values-in-different-order' => [
                '{"a": {"x": 1}, "a": {"y": 1}}',
                '{"a": {"y": 1}, "a": {"x": 1}}',
            ],
            'object-with-properties-in-different-order' => [
                '{"a": 1, "b": 2}',
                '{"b": 2, "a": 1}',
            ],
            'object-with-three-duplicate-names-in-different-order' => [
                '{"a": 1, "a": 2, "a": 3}',
                '{"a": 3, "a": 2, "a": 1}',
            ],
            'string-with-escape-sequence' => [
                '"é"',
                '"é"',
            ],
            'true' => [
                'true',
                'true',
            ],
        ];

        foreach ($values as $key => [$json, $equalJson]) {
            yield $key => [
                $json,
                $equalJson,
            ];
        }
    }

    private static function parse(string $json): Node\Node
    {
        $raw = Raw::fromString($json);

        $parser = new Parser();

        return $parser->parse(
            $raw,
            MaximumDepth::default(),
        );
    }
}
