<?php

declare(strict_types=1);

namespace OxidNova\Quality\Tests\Unit\Template;

use InvalidArgumentException;
use OxidNova\Quality\Template\PackageName;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PackageNameTest extends TestCase
{
    #[DataProvider('namespaces')]
    public function testNamespaceFollowsThePackageName(string $package, string $namespace): void
    {
        self::assertSame($namespace, (new PackageName($package))->namespace());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function namespaces(): iterable
    {
        yield 'one word' => ['kernel', 'OxidNova\Kernel'];
        yield 'two words' => ['kernel-contracts', 'OxidNova\KernelContracts'];
        yield 'domain module' => ['domain-catalog', 'OxidNova\Domain\Catalog'];
        yield 'merchant SDK' => ['merchant-sdk', 'OxidNova\MerchantSdk'];
        yield 'test kit' => ['merchant-sdk-testkit', 'OxidNova\MerchantSdkTestkit'];
        yield 'plugin' => ['plugin-payment-stripe', 'OxidNova\Plugin\PaymentStripe'];
    }

    #[DataProvider('invalidNames')]
    public function testInvalidNameIsRefused(string $package): void
    {
        $this->expectException(InvalidArgumentException::class);

        new PackageName($package);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidNames(): iterable
    {
        yield 'with vendor' => ['oxid-nova/kernel'];
        yield 'upper case' => ['Kernel'];
        yield 'empty' => [''];
        yield 'underscore' => ['kernel_contracts'];
    }
}
