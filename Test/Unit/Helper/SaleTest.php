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

namespace SearchSpring\Feed\Test\Unit\Helper;

use Magento\Framework\DB\Select;
use Magento\Sales\Model\ResourceModel\Order\Item\Collection;
use Magento\Sales\Model\ResourceModel\Order\Item\CollectionFactory;
use Magento\Store\Model\StoresConfig;
use PHPUnit\Framework\TestCase;
use SearchSpring\Feed\Api\Data\SalesDataInterfaceFactory;
use SearchSpring\Feed\Helper\Sale;

class SaleTest extends TestCase
{
    public function testRowRangeChunksAreOrderedByItemId(): void
    {
        $calls = [];
        $select = $this->createMock(Select::class);
        $select->method('order')->willReturnCallback(function ($spec) use (&$calls, $select) {
            $calls[] = 'order:' . $spec;
            return $select;
        });
        $select->method('limit')->willReturnCallback(function ($count, $offset) use (&$calls, $select) {
            $calls[] = 'limit:' . $count . ',' . $offset;
            return $select;
        });

        $collection = $this->createMock(Collection::class);
        $collection->method('getSelect')->willReturn($select);
        $collection->method('getIterator')->willReturn(new \ArrayIterator([]));
        $factory = $this->createMock(CollectionFactory::class);
        $factory->method('create')->willReturn($collection);

        $helper = new Sale(
            $this->createMock(StoresConfig::class),
            $factory,
            $this->createMock(SalesDataInterfaceFactory::class)
        );

        $this->assertSame([], $helper->getSales('All', '101,100'));
        $this->assertSame(['order:main_table.item_id ASC', 'limit:100,100'], $calls);
    }
}
