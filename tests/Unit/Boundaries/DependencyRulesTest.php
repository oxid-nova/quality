<?php

declare(strict_types=1);

namespace OxidNova\Quality\Tests\Unit\Boundaries;

use OxidNova\Quality\Boundaries\DependencyRules;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class DependencyRulesTest extends TestCase
{
    /**
     * @param list<string> $requires
     */
    #[DataProvider('permitted')]
    public function testPermittedRequirementHasNoViolation(string $package, array $requires): void
    {
        self::assertSame([], $this->rules()->violations($this->manifest($package, $requires)));
    }

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function permitted(): iterable
    {
        yield 'contracts require nothing' => ['platform-contracts', []];
        yield 'kernel requires its contracts' => ['kernel', ['kernel-contracts', 'platform-contracts']];
        yield 'domain module requires kernel contracts' => ['domain-catalog', ['kernel-contracts']];
        yield 'domain module requires the interfaces of a different domain module' => [
            'domain-checkout',
            ['kernel-contracts', 'domain-user-contracts', 'domain-catalog-contracts'],
        ];
        yield 'interfaces of a domain module require nothing' => ['domain-user-contracts', []];
        yield 'runtime requires kernel and domain modules' => ['platform', ['kernel', 'domain-cart']];
        yield 'merchant SDK requires the public contracts' => ['merchant-sdk', ['platform-contracts']];
        yield 'test kit requires the SDK' => ['merchant-sdk-testkit', ['merchant-sdk']];
        yield 'plugin requires the SDK' => ['plugin-payment-stripe', ['merchant-sdk']];
        yield 'merchant application requires the SDK and plugins' => [
            'merchant-server',
            ['merchant-sdk', 'plugin-payment-stripe'],
        ];
    }

    #[DataProvider('forbidden')]
    public function testForbiddenRequirementIsAViolation(string $package, string $required): void
    {
        $violations = $this->rules()->violations($this->manifest($package, [$required]));

        self::assertSame(
            ['require: "oxid-nova/' . $required . '" is not permitted for this package type.'],
            $violations,
        );
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function forbidden(): iterable
    {
        yield 'kernel never requires a domain module' => ['kernel', 'domain-catalog'];
        yield 'domain module never requires the kernel' => ['domain-catalog', 'kernel'];
        yield 'domain module never requires a different domain module' => ['domain-checkout', 'domain-cart'];
        yield 'kernel contracts require nothing' => ['kernel-contracts', 'kernel'];
        yield 'interfaces of a domain module never require a domain module' => ['domain-user-contracts', 'domain-user'];
        yield 'interfaces of a domain module never require the kernel contracts' => [
            'domain-user-contracts',
            'kernel-contracts',
        ];
        yield 'kernel never requires the interfaces of a domain module' => ['kernel', 'domain-user-contracts'];
        yield 'merchant SDK never requires the interfaces of a domain module' => [
            'merchant-sdk',
            'domain-user-contracts',
        ];
        yield 'merchant SDK never requires the kernel' => ['merchant-sdk', 'kernel'];
        yield 'merchant SDK never requires kernel contracts' => ['merchant-sdk', 'kernel-contracts'];
        yield 'merchant SDK never requires a domain module' => ['merchant-sdk', 'domain-orders'];
        yield 'plugin never requires the kernel' => ['plugin-payment-stripe', 'kernel'];
        yield 'plugin never requires a domain module' => ['plugin-payment-stripe', 'domain-payment'];
        yield 'public contracts never require the kernel' => ['platform-contracts', 'kernel'];
        yield 'merchant application never requires the kernel' => ['merchant-server', 'kernel'];
        yield 'merchant application never requires kernel contracts' => ['merchant-server', 'kernel-contracts'];
        yield 'merchant application never requires a domain module' => ['merchant-server', 'domain-orders'];
        yield 'merchant application never requires the public contracts itself' => [
            'merchant-server',
            'platform-contracts',
        ];
    }

    public function testPackagesOfOtherVendorsAreNotChecked(): void
    {
        $manifest = ['name' => 'oxid-nova/kernel', 'require' => ['php' => '^8.4', 'symfony/http-kernel' => '^8.0']];

        self::assertSame([], $this->rules()->violations($manifest));
    }

    public function testDevelopmentRequirementsAreChecked(): void
    {
        $manifest = ['name' => 'oxid-nova/merchant-sdk', 'require-dev' => ['oxid-nova/kernel' => '^1.0']];

        self::assertSame(
            ['require-dev: "oxid-nova/kernel" is not permitted for this package type.'],
            $this->rules()->violations($manifest),
        );
    }

    public function testQualityIsPermittedAsDevelopmentRequirement(): void
    {
        $manifest = ['name' => 'oxid-nova/domain-stock', 'require-dev' => ['oxid-nova/quality' => '^1.0']];

        self::assertSame([], $this->rules()->violations($manifest));
    }

    public function testRuntimeTestsMayReadThePublicContracts(): void
    {
        $manifest = ['name' => 'oxid-nova/platform', 'require-dev' => ['oxid-nova/platform-contracts' => '^1.0']];

        self::assertSame([], $this->rules()->violations($manifest));
    }

    public function testRuntimeNeverRequiresThePublicContractsItself(): void
    {
        self::assertSame(
            ['require: "oxid-nova/platform-contracts" is not permitted for this package type.'],
            $this->rules()->violations($this->manifest('platform', ['platform-contracts'])),
        );
    }

    public function testPackageTypeWithoutRuleIsRefused(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('No dependency rule for package "something-new"');

        $this->rules()->violations($this->manifest('something-new', []));
    }

    public function testPackageOfAnotherVendorIsRefused(): void
    {
        $this->expectException(RuntimeException::class);

        $this->rules()->violations(['name' => 'acme/erp-connector']);
    }

    private function rules(): DependencyRules
    {
        return DependencyRules::fromFile(dirname(__DIR__, 3) . '/config/boundaries.php');
    }

    /**
     * @param list<string> $requires
     * @return array<string, mixed>
     */
    private function manifest(string $package, array $requires): array
    {
        $require = ['php' => '^8.4'];
        foreach ($requires as $required) {
            $require['oxid-nova/' . $required] = '^1.0';
        }

        return ['name' => 'oxid-nova/' . $package, 'require' => $require];
    }
}
