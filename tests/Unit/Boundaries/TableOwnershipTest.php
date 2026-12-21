<?php

declare(strict_types=1);

namespace OxidNova\Quality\Tests\Unit\Boundaries;

use OxidNova\Quality\Boundaries\TableOwnership;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A domain module owns its tables and reads no table of a different module (architecture: section 7.2
 * rule 4, Appendix A.6 rule 2). The name of each table of a module starts with the name of the module.
 */
final class TableOwnershipTest extends TestCase
{
    #[DataProvider('ownTables')]
    public function testTableOfTheModuleIsNoViolation(string $code): void
    {
        self::assertSame([], TableOwnership::forPackage('domain-user')?->violations("<?php\n" . $code));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function ownTables(): iterable
    {
        yield 'query builder' => ['$query->select("u.*")->from("user_users", "u");'];
        yield 'join' => ['$query->innerJoin("u", "user_addresses", "a", "a.user_id = u.id");'];
        yield 'write' => ['$connection->insert("user_users", ["catalog_id" => 1]);'];
        yield 'schema' => ['$schema->createTable("user_group_members");'];
        yield 'statement' => ['$connection->executeStatement("DELETE FROM user_sessions WHERE id = ?");'];
        yield 'column with the name of a different module' => ['$row->integer("catalog_product_id");'];
        yield 'method with the same name and no table' => ['$limit = Limit::from($request); $view->update($time);'];
        yield 'text that is no statement' => ['throw new Failure("Take the cursor from the page before.");'];
        yield 'table in a variable' => ['$query->from($table, "t");'];
    }

    #[DataProvider('foreignTables')]
    public function testTableOfADifferentOwnerIsAViolation(string $code, string $table): void
    {
        $violations = TableOwnership::forPackage('domain-user')?->violations("<?php\n\n" . $code);

        self::assertSame(['line 3: the table "' . $table . '" does not start with "user_".'], $violations);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function foreignTables(): iterable
    {
        yield 'query builder' => ['$query->select("p.sku")->from("catalog_products", "p");', 'catalog_products'];
        yield 'join' => ['$query->leftJoin("u", "checkout_baskets", "b", "b.user_id = u.id");', 'checkout_baskets'];
        yield 'write' => ['$connection->update("kernel_clients", ["scopes" => "[]"]);', 'kernel_clients'];
        yield 'delete' => ['$connection->delete("kernel_tokens", ["id" => $id]);', 'kernel_tokens'];
        yield 'schema' => ['$schema->createTable("accounts");', 'accounts'];
        yield 'statement' => ['$connection->fetchOne("SELECT 1 FROM kernel_plugins");', 'kernel_plugins'];
        yield 'statement with a join' => [
            '$connection->fetchAllAssociative("SELECT * FROM user_users u JOIN catalog_products p ON 1 = 1");',
            'catalog_products',
        ];
        yield 'insert statement' => ['$sql = \'INSERT INTO kernel_outbox (body) VALUES (?)\';', 'kernel_outbox'];
    }

    public function testStatementInAHeredocIsReportedWithItsLine(): void
    {
        $code = "<?php\n\$sql = <<<SQL\n    UPDATE catalog_products SET active = 0\n    SQL;\n";

        self::assertSame(
            ['line 3: the table "catalog_products" does not start with "user_".'],
            TableOwnership::forPackage('domain-user')?->violations($code),
        );
    }

    public function testEachViolationOfAFileIsReported(): void
    {
        $code = "<?php\n\$a->from('catalog_products', 'p');\n\$a->from('user_users', 'u');\n"
            . "\$a->insert('kernel_audit', []);\n";

        self::assertSame([
            'line 2: the table "catalog_products" does not start with "user_".',
            'line 4: the table "kernel_audit" does not start with "user_".',
        ], TableOwnership::forPackage('domain-user')?->violations($code));
    }

    public function testNameOfTheModuleWithAHyphenGivesAPrefixWithAnUnderscore(): void
    {
        $code = '<?php $q->from("gift_card_codes", "c");';
        $violations = TableOwnership::forPackage('domain-gift-card')?->violations($code);

        self::assertSame([], $violations);
    }

    /**
     * Only a domain module has the rule: the kernel has its own tables, and the interfaces of a module and
     * the tier-3 packages have no platform table.
     */
    #[DataProvider('packagesWithoutTheRule')]
    public function testOtherPackageTypeHasNoRule(string $package): void
    {
        self::assertNull(TableOwnership::forPackage($package));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function packagesWithoutTheRule(): iterable
    {
        yield 'kernel' => ['kernel'];
        yield 'interfaces of a module' => ['domain-user-contracts'];
        yield 'runtime' => ['platform'];
        yield 'merchant application' => ['merchant-server'];
    }
}
