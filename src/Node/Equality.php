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
 * @internal
 */
final class Equality
{
    /**
     * @var array<int, ArrayNode|ObjectNode>
     */
    private array $containers = [];

    /**
     * @var array<int, ArrayNode|ObjectNode>
     */
    private array $otherContainers = [];

    private function __construct()
    {
    }

    public static function create(): self
    {
        return new self();
    }

    /**
     * @throws CyclicNodeDetected
     */
    public function equals(
        Node $node,
        Node $other
    ): bool {
        if ($node instanceof ArrayNode) {
            if (!$other instanceof ArrayNode) {
                return false;
            }

            return $this->equalsArrayNode(
                $node,
                $other,
            );
        }

        if ($node instanceof ObjectNode) {
            if (!$other instanceof ObjectNode) {
                return false;
            }

            return $this->equalsObjectNode(
                $node,
                $other,
            );
        }

        return $node->equals($other);
    }

    /**
     * @throws CyclicNodeDetected
     */
    private function equalsArrayNode(
        ArrayNode $node,
        ArrayNode $other
    ): bool {
        if ($node->count() !== $other->count()) {
            return false;
        }

        $this->enter(
            $node,
            $other,
        );

        $otherElements = $other->elements();

        foreach ($node->elements() as $index => $element) {
            $isEqual = $this->equals(
                $element,
                $otherElements[$index],
            );

            if (!$isEqual) {
                $this->leave(
                    $node,
                    $other,
                );

                return false;
            }
        }

        $this->leave(
            $node,
            $other,
        );

        return true;
    }

    /**
     * @throws CyclicNodeDetected
     */
    private function equalsObjectNode(
        ObjectNode $node,
        ObjectNode $other
    ): bool {
        if ($node->count() !== $other->count()) {
            return false;
        }

        $this->enter(
            $node,
            $other,
        );

        /** @var array<string, array<int, Node>> $unmatchedValues */
        $unmatchedValues = [];

        foreach ($other->properties() as $property) {
            $unmatchedValues[$property->name()->toString()][] = $property->value();
        }

        foreach ($node->properties() as $property) {
            $name = $property->name()->toString();

            if (!\array_key_exists($name, $unmatchedValues)) {
                $this->leave(
                    $node,
                    $other,
                );

                return false;
            }

            $remainingValues = $this->withoutFirstEqualValue(
                $property->value(),
                $unmatchedValues[$name],
            );

            if (\count($remainingValues) === \count($unmatchedValues[$name])) {
                $this->leave(
                    $node,
                    $other,
                );

                return false;
            }

            $unmatchedValues[$name] = $remainingValues;

            if ([] === $unmatchedValues[$name]) {
                unset($unmatchedValues[$name]);
            }
        }

        $this->leave(
            $node,
            $other,
        );

        return true;
    }

    /**
     * @param array<int, Node> $values
     *
     * @throws CyclicNodeDetected
     *
     * @return array<int, Node>
     */
    private function withoutFirstEqualValue(
        Node $value,
        array $values
    ): array {
        foreach ($values as $index => $candidate) {
            $isEqual = $this->equals(
                $value,
                $candidate,
            );

            if ($isEqual) {
                unset($values[$index]);

                return $values;
            }
        }

        return $values;
    }

    /**
     * @param ArrayNode|ObjectNode $node
     * @param ArrayNode|ObjectNode $other
     *
     * @throws CyclicNodeDetected
     */
    private function enter(
        Node $node,
        Node $other
    ): void {
        $id = \spl_object_id($node);

        if (\array_key_exists($id, $this->containers)) {
            throw CyclicNodeDetected::fromNode($node);
        }

        $otherId = \spl_object_id($other);

        if (\array_key_exists($otherId, $this->otherContainers)) {
            throw CyclicNodeDetected::fromNode($other);
        }

        $this->containers[$id] = $node;
        $this->otherContainers[$otherId] = $other;
    }

    /**
     * @param ArrayNode|ObjectNode $node
     * @param ArrayNode|ObjectNode $other
     */
    private function leave(
        Node $node,
        Node $other
    ): void {
        unset(
            $this->containers[\spl_object_id($node)],
            $this->otherContainers[\spl_object_id($other)],
        );
    }
}
