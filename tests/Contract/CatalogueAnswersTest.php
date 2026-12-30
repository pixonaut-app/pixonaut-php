<?php

declare(strict_types=1);

namespace Pixonaut\Sdk\Tests\Contract;

use PHPUnit\Framework\TestCase;
use Pixonaut\Sdk\Generated\Model\BlanksFromCatalogueRequest;
use Pixonaut\Sdk\Generated\Model\BlanksFromCatalogueRequestProductsItem;
use Pixonaut\Sdk\Generated\Model\BlanksFromCatalogueResponseResultsItemStarted;
use Pixonaut\Sdk\Tests\Contract\Support\ContractClient;

/**
 * A printshop's catalogue as the API answers it: its products, the products
 * imported as blanks, each answered its own result, and how an import
 * stands. Every answer is the spec's own example (the fake checks it), and the
 * SDK reads it.
 */
final class CatalogueAnswersTest extends TestCase
{
    private const HTTP_OK = 200;

    private const CONNECTION_ID = 'psc_printful';

    /** The product the spec's examples import. */
    private const PRODUCT_ID = '71';

    public function testTheCataloguesProductsAreRead(): void
    {
        $client = new ContractClient();
        $client->fake()->answerExample('printshopCatalogueProducts.list', self::HTTP_OK);

        $page = $client->pixonaut->printshops()->listCatalogueProducts(self::CONNECTION_ID, search: 'bella');

        self::assertSame([], $client->fake()->violations());
        self::assertNotSame([], $page->products);
        $product = $page->products[0];
        self::assertSame(self::PRODUCT_ID, $product->productId);
        self::assertTrue($product->hasImportedBlank);
        self::assertNotNull($product->importedBlankId);
    }

    public function testEachProductOfAnImportIsAnsweredItsOwnResult(): void
    {
        $client = new ContractClient();
        $client->fake()->answerExample('blanks.fromCatalogue', self::HTTP_OK);

        $import = $client->pixonaut->blanks()->importFromCatalogue(new BlanksFromCatalogueRequest(
            connectionId: self::CONNECTION_ID,
            products: [
                new BlanksFromCatalogueRequestProductsItem(productId: self::PRODUCT_ID, name: 'Bella 3001'),
            ],
        ));

        self::assertSame([], $client->fake()->violations());
        self::assertNotSame([], $import->results);
        $first = $import->results[0];
        self::assertInstanceOf(BlanksFromCatalogueResponseResultsItemStarted::class, $first);
        self::assertSame(self::PRODUCT_ID, $first->productId);
        self::assertNotSame('', $first->blankId);
    }

    public function testAnImportsProgressIsRead(): void
    {
        $client = new ContractClient();
        $client->fake()->answerExample('blanks.import.get', self::HTTP_OK);

        $import = $client->pixonaut->blanks()->getImport('blank_bella_3001');

        self::assertSame([], $client->fake()->violations());
        self::assertSame('ready', $import->status);
    }
}
