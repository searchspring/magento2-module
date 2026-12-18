<?php
/**
 * Copyright (C) 2023 Searchspring <https://searchspring.com>
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, version 3 of the License.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */

declare(strict_types=1);

namespace SearchSpring\Feed\Test\Unit\Model;

use Magento\Cron\Model\ResourceModel\Schedule\Collection;
use Magento\Cron\Model\ResourceModel\Schedule\CollectionFactory;
use PHPUnit\Framework\TestCase;
use SearchSpring\Feed\Model\GetCronStatus;

class GetCronStatusTest extends TestCase
{
    public function testPagesAreOrderedByScheduledAtThenScheduleId(): void
    {
        $orders = [];
        $collection = $this->createMock(Collection::class);
        $collection->method('addFieldToFilter')->willReturnSelf();
        $collection->method('setOrder')->willReturnCallback(function ($field, $direction) use (&$orders, $collection) {
            $orders[] = $field . ' ' . $direction;
            return $collection;
        });
        $collection->method('getSize')->willReturn(0);
        $collection->expects($this->once())->method('setPageSize')->with(5)->willReturnSelf();
        $collection->expects($this->once())->method('setCurPage')->with(2)->willReturnSelf();
        $collection->method('getItems')->willReturn([]);
        $factory = $this->createMock(CollectionFactory::class);
        $factory->method('create')->willReturn($collection);

        $result = (new GetCronStatus($factory))->getList('', 2, 5);

        $this->assertSame(['scheduled_at DESC', 'schedule_id DESC'], $orders);
        $this->assertSame([], $result['data']['cron_jobs']);
    }
}
