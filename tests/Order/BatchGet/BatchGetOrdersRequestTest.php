<?php

declare(strict_types=1);

namespace Tests\Order\BatchGet;

use Imdhemy\GooglePlay\Order\BatchGet\BatchGetOrdersRequest;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class BatchGetOrdersRequestTest extends TestCase
{
    #[Test]
    #[DataProvider('provide_valid_order_id_counts')]
    public function it_accepts_between_one_and_one_thousand_order_ids(int $count): void
    {
        $orderIds = $this->orderIds($count);

        $request = new BatchGetOrdersRequest(packageName: 'com.example.app', orderIds: $orderIds);

        $this->assertSame($orderIds, $request->orderIds);
    }

    public static function provide_valid_order_id_counts(): iterable
    {
        yield 'one' => [1];
        yield 'maximum' => [1_000];
    }

    #[Test]
    #[DataProvider('provide_invalid_order_id_counts')]
    public function it_rejects_a_number_of_order_ids_outside_the_documented_range(int $count): void
    {
        $orderIds = $this->orderIds($count);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Between 1 and 1000 order IDs are required.');

        new BatchGetOrdersRequest(packageName: 'com.example.app', orderIds: $orderIds);
    }

    public static function provide_invalid_order_id_counts(): iterable
    {
        yield 'none' => [0];
        yield 'above maximum' => [1_001];
    }

    #[Test]
    public function it_rejects_duplicate_order_ids(): void
    {
        $orderIds = ['GPA.1111-2222-3333-44444', 'GPA.5555-6666-7777-88888', 'GPA.1111-2222-3333-44444'];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The order IDs must be distinct.');

        new BatchGetOrdersRequest(packageName: 'com.example.app', orderIds: $orderIds);
    }

    /**
     * @return list<string>
     */
    private function orderIds(int $count): array
    {
        return array_map(
            callback: static fn (int $index): string => sprintf('GPA.0000-0000-0000-%05d', $index),
            array: $count > 0 ? range(1, $count) : [],
        );
    }
}
