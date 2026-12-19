<?php

declare(strict_types=1);

namespace Imdhemy\GooglePlay\Order\BatchGet;

use Imdhemy\GooglePlay\Order\Model\Order;

final readonly class BatchGetOrdersResponse
{
    /**
     * @param list<Order> $orders The requested orders mapped into typed models
     * @param string      $body   The unmodified response body, for values the typed models cannot represent exactly
     */
    public function __construct(
        public array $orders,
        public string $body,
    ) {
    }
}
