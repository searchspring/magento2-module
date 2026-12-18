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

use Magento\Customer\Model\ResourceModel\Customer\Collection;
use Magento\Customer\Model\ResourceModel\Customer\CollectionFactory;
use Magento\Framework\DB\Select;
use PHPUnit\Framework\TestCase;
use SearchSpring\Feed\Api\Data\CustomersDataInterfaceFactory;
use SearchSpring\Feed\Helper\Customer;

class CustomerTest extends TestCase
{
    public function testRowRangeChunksAreOrderedByEntityId(): void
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
        $collection->method('getItems')->willReturn([]);
        $factory = $this->createMock(CollectionFactory::class);
        $factory->method('create')->willReturn($collection);

        $helper = new Customer($factory, $this->createMock(CustomersDataInterfaceFactory::class));

        $this->assertSame([], $helper->getCustomers('All', '1,50'));
        $this->assertSame(['order:e.entity_id ASC', 'limit:50,0'], $calls);
    }
}
