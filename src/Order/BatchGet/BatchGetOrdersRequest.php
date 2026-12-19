<?php

declare(strict_types=1);

namespace Imdhemy\GooglePlay\Order\BatchGet;

use InvalidArgumentException;

final readonly class BatchGetOrdersRequest
{
    private const int MAX_ORDER_IDS = 1_000;

    /**
     * @param string       $packageName The package name of the application, for example 'com.some.thing'
     * @param list<string> $orderIds    Between 1 and 1,000 distinct order IDs provided to users when the orders were
     *                                  purchased
     */
    public function __construct(
        public string $packageName,
        public array $orderIds,
    ) {
        if ([] === $orderIds || count($orderIds) > self::MAX_ORDER_IDS) {
            throw new InvalidArgumentException(sprintf('Between 1 and %d order IDs are required.', self::MAX_ORDER_IDS));
        }

        if (count(array_unique($orderIds)) !== count($orderIds)) {
            throw new InvalidArgumentException('The order IDs must be distinct.');
        }
    }
}
