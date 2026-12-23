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

namespace SearchSpring\Feed\Test\Unit\Model\Feed\DataProvider\Product;

use Magento\Catalog\Model\ResourceModel\Eav\Attribute;
use Magento\Catalog\Model\Product;
use PHPUnit\Framework\TestCase;
use SearchSpring\Feed\Api\Data\FeedSpecificationInterface;
use SearchSpring\Feed\Model\Feed\DataProvider\Attribute\ValueProcessor;
use SearchSpring\Feed\Model\Feed\DataProvider\Product\GetChildProductsData;

class GetChildProductsDataTest extends TestCase
{
    private $valueProcessorMock;

    private $getChildProductsData;

    public function setUp(): void
    {
        $this->valueProcessorMock = $this->createMock(ValueProcessor::class);
        $this->getChildProductsData = new GetChildProductsData($this->valueProcessorMock);
    }

    public function testGetProductData()
    {
        $childAttributeMock = $this->createMock(Attribute::class);
        $childAttributeMockSecond = $this->createMock(Attribute::class);
        $childAttributeMock->expects($this->any())
            ->method('getAttributeCode')
            ->willReturn('child_code_1');
        $childAttributeMockSecond->expects($this->any())
            ->method('getAttributeCode')
            ->willReturn('child_code_2');
        $feedSpecificationMock = $this->getMockBuilder(FeedSpecificationInterface::class)->getMock();
        $feedSpecificationMock->expects($this->once())
            ->method('getIgnoreFields')
            ->willReturn([]);

        $childProductMock = $this->createMock(Product::class);
        $childProductMock->expects($this->exactly(2))
            ->method('getData')
            ->willReturnCallback(function ($key) {
                return ['child_code_1' => 'test_value_1', 'child_code_2' => 'test_value_2'][$key];
            });
        $childProductMockSecond = $this->createMock(Product::class);
        $childProductMockSecond->expects($this->exactly(2))
            ->method('getData')
            ->willReturnCallback(function ($key) {
                return ['child_code_1' => 'test_value_3', 'child_code_2' => 'test_value_4'][$key];
            });

        // every child, then every attribute, in call order ($this->at() was removed in PHPUnit 10)
        $expectedValues = [
            [$childAttributeMock, 'test_value_1', $childProductMock],
            [$childAttributeMockSecond, 'test_value_2', $childProductMock],
            [$childAttributeMock, 'test_value_3', $childProductMockSecond],
            [$childAttributeMockSecond, 'test_value_4', $childProductMockSecond],
        ];
        $this->valueProcessorMock->expects($this->exactly(4))
            ->method('getValue')
            ->willReturnCallback(function ($attribute, $value, $product) use (&$expectedValues) {
                [$expectedAttribute, $expectedValue, $expectedProduct] = array_shift($expectedValues);
                $this->assertSame($expectedAttribute, $attribute);
                $this->assertSame($expectedValue, $value);
                $this->assertSame($expectedProduct, $product);
                return $value;
            });

        // child_sku, child_name and child_final_price are added by another data provider since 2.4.2
        $this->assertSame(
            [
                'child_code_1' => [
                    0 => 'test_value',
                    1 => 'test_value_1',
                    2 => 'test_value_3'
                ],
                'child_code_2' => [
                    0 => 'test_value_1',
                    1 => 'test_value_2',
                    2 => 'test_value_4'
                ],
            ],
            $this->getChildProductsData->getProductData(
                [
                    'child_code_1' => 'test_value',
                    'child_code_2' => 'test_value_1',
                ],
                [$childProductMock, $childProductMockSecond],
                [$childAttributeMock, $childAttributeMockSecond],
                $feedSpecificationMock
            )
        );
    }
}
