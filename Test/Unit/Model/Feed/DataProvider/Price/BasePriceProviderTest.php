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

namespace SearchSpring\Feed\Test\Unit\Model\Feed\DataProvider\Price;

use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Type;
use SearchSpring\Feed\Model\Feed\DataProvider\Price\BasePriceProvider;
use Magento\Catalog\Pricing\Price\FinalPrice;
use Magento\Catalog\Pricing\Price\RegularPrice;
use SearchSpring\Feed\Model\Feed\DataProvider\PricesProvider;
use Magento\Framework\Pricing\PriceInfoInterface;
use Magento\Framework\Pricing\Price\PriceInterface;

class BasePriceProviderTest extends \PHPUnit\Framework\TestCase
{
    private $typeMock;

    private $basePriceProvider;

    public function setUp(): void
    {
        $this->typeMock = $this->createMock(Type::class);
        $this->basePriceProvider = new BasePriceProvider($this->typeMock);
    }

    public function testGetPrices()
    {
        $priceInterfaceMock = $this->getMockForAbstractClass(PriceInterface::class);
        $regularPriceMock = $this->createMock(RegularPrice::class);
        $finalPriceMock = $this->createMock(FinalPrice::class);
        $priceInfoInterfaceMock = $this->getMockForAbstractClass(PriceInfoInterface::class);
        $productMock = $this->getMockBuilder(Product::class)
            ->disableOriginalConstructor()
            ->getMock();
        $productMock->expects($this->any())
            ->method('getPriceInfo')
            ->willReturn($priceInfoInterfaceMock);
        // prices in call order ($this->at() was removed in PHPUnit 10)
        $expectedPrices = [
            [FinalPrice::PRICE_CODE, $finalPriceMock],
            [RegularPrice::PRICE_CODE, $regularPriceMock],
            [FinalPrice::PRICE_CODE, $finalPriceMock],
        ];
        $priceInfoInterfaceMock->expects($this->exactly(3))
            ->method('getPrice')
            ->willReturnCallback(function ($priceCode) use (&$expectedPrices) {
                [$expectedCode, $price] = array_shift($expectedPrices);
                $this->assertSame($expectedCode, $priceCode);
                return $price;
            });
        $finalPriceMock->expects($this->once())
            ->method('getMinimalPrice')
            ->willReturn($priceInterfaceMock);
        $finalPriceMock->expects($this->once())
            ->method('getMaximalPrice')
            ->willReturn($priceInterfaceMock);

        $regularPriceMock->expects($this->once())
            ->method('getValue')
            ->willReturn(0.5);
        $priceInterfaceMock->expects($this->any())
            ->method('getValue')
            ->willReturn(1.0);

        $this->assertSame(
            [
                FinalPrice::PRICE_CODE => 1.0,
                RegularPrice::PRICE_CODE => 0.5,
                PricesProvider::MAX_PRICE_KEY => 1.0
            ],
            $this->basePriceProvider->getPrices($productMock, [])
        );
    }
}
