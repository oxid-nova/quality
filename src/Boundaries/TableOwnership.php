<?php

declare(strict_types=1);

namespace OxidNova\Quality\Boundaries;

use PhpToken;

/**
 * A domain module owns its tables: the name of each table that its code names starts with the name of the
 * module ("domain-user" owns "user_*"). A table of the kernel or of a different module is a violation
 * (architecture: section 7.2 rule 4, Appendix A.6 rule 2).
 *
 * The check reads two things: the table argument of the query builder and schema methods, when it is a
 * text, and a statement in a text after the SQL words FROM, JOIN, INTO and UPDATE in capital letters. It
 * does not see a table name that comes from a variable.
 */
final readonly class TableOwnership
{
    private const string MODULE = '/^domain-([a-z0-9-]+)$/';
    private const string INTERFACES = '-contracts';

    /** Method name => position of the argument that is the table. */
    private const array TABLE_ARGUMENT = [
        'from' => 0,
        'insert' => 0,
        'update' => 0,
        'delete' => 0,
        'createTable' => 0,
        'dropTable' => 0,
        'getTable' => 0,
        'hasTable' => 0,
        'join' => 1,
        'innerJoin' => 1,
        'leftJoin' => 1,
        'rightJoin' => 1,
    ];

    private const array CALL = [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON];
    private const array TEXT = [T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE];
    private const string STATEMENT = '/\b(?:FROM|JOIN|INTO|UPDATE)\s+([a-z_][a-z0-9_]*)/';

    private function __construct(private string $prefix)
    {
    }

    /**
     * @param string $package the package name without the vendor prefix
     *
     * @return self|null null for a package that is not a domain module
     */
    public static function forPackage(string $package): ?self
    {
        if (preg_match(self::MODULE, $package, $match) !== 1 || str_ends_with($package, self::INTERFACES)) {
            return null;
        }

        return new self(str_replace('-', '_', $match[1]) . '_');
    }

    /**
     * @param string $code the content of one PHP file
     *
     * @return list<string> one message for each table that the module does not own
     */
    public function violations(string $code): array
    {
        $tokens = array_values(array_filter(
            PhpToken::tokenize($code),
            static fn (PhpToken $token): bool => !$token->isIgnorable(),
        ));
        $violations = [];
        foreach ($tokens as $position => $token) {
            foreach ($this->tablesAt($tokens, $position) as $table) {
                if (!str_starts_with($table, $this->prefix)) {
                    $text = 'line %d: the table "%s" does not start with "%s".';
                    $violations[] = sprintf($text, $token->line, $table, $this->prefix);
                }
            }
        }

        return $violations;
    }

    /**
     * @param list<PhpToken> $tokens
     *
     * @return list<string> the table names that the token at the position names
     */
    private function tablesAt(array $tokens, int $position): array
    {
        $token = $tokens[$position];
        if ($token->is(self::TEXT)) {
            preg_match_all(self::STATEMENT, $token->text, $matches);

            return $matches[1];
        }
        $argument = self::TABLE_ARGUMENT[$token->text] ?? null;
        $isCall = $token->is(T_STRING)
            && ($tokens[$position - 1] ?? null)?->is(self::CALL) === true
            && ($tokens[$position + 1] ?? null)?->text === '(';
        if ($argument === null || !$isCall) {
            return [];
        }
        $table = self::textArgument($tokens, $position + 2, $argument);

        return $table === null ? [] : [$table];
    }

    /**
     * @param list<PhpToken> $tokens
     * @param int $start the position of the first token after the opening bracket of the call
     *
     * @return string|null the argument at the position when it is one text; null for each other argument
     */
    private static function textArgument(array $tokens, int $start, int $wanted): ?string
    {
        $depth = 0;
        $argument = 0;
        $found = [];
        for ($position = $start; isset($tokens[$position]) && $depth >= 0; $position++) {
            $text = $tokens[$position]->text;
            $depth += match (true) {
                in_array($text, ['(', '[', '{'], true) => 1,
                in_array($text, [')', ']', '}'], true) => -1,
                default => 0,
            };
            if ($depth === 0 && $text === ',') {
                $argument++;

                continue;
            }
            if ($argument === $wanted && $depth >= 0) {
                $found[] = $tokens[$position];
            }
        }
        $isText = count($found) === 1 && $found[0]->is(T_CONSTANT_ENCAPSED_STRING);

        return $isText ? substr($found[0]->text, 1, -1) : null;
    }
}
