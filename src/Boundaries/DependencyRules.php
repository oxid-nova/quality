<?php

declare(strict_types=1);

namespace OxidNova\Quality\Boundaries;

use RuntimeException;

/**
 * Which oxid-nova packages a package may require. The rules are the tier boundaries of the architecture:
 * tier 3 never requires kernel or domain code, and a domain module never requires a different domain module.
 */
final readonly class DependencyRules
{
    private const string VENDOR = 'oxid-nova/';

    /**
     * @param array<string, array{require: list<string>, require-dev: list<string>}> $rules
     *        key: package name pattern without the vendor prefix
     */
    private function __construct(private array $rules)
    {
    }

    public static function fromFile(string $file): self
    {
        $rules = [];
        foreach (self::listOf(require $file, $file) as $pattern => $rule) {
            $sections = self::listOf($rule, $file);
            $rules[(string) $pattern] = [
                'require' => self::patterns($sections['require'] ?? null, $file),
                'require-dev' => self::patterns($sections['require-dev'] ?? null, $file),
            ];
        }

        return new self($rules);
    }

    /**
     * @return array<mixed>
     */
    private static function listOf(mixed $value, string $file): array
    {
        return is_array($value) ? $value : throw new RuntimeException($file . ' does not hold valid rules.');
    }

    /**
     * @return list<string>
     */
    private static function patterns(mixed $value, string $file): array
    {
        return array_values(array_filter(self::listOf($value, $file), is_string(...)));
    }

    /**
     * @param array<mixed> $manifest the decoded composer.json
     * @return list<string> one message for each requirement that the rules do not permit
     */
    public function violations(array $manifest): array
    {
        $name = $manifest['name'] ?? null;
        if (!is_string($name) || !str_starts_with($name, self::VENDOR)) {
            throw new RuntimeException('The package name in composer.json must start with "' . self::VENDOR . '".');
        }
        $rule = $this->ruleFor(substr($name, strlen(self::VENDOR)));

        return [
            ...$this->forbidden($manifest, 'require', $rule['require']),
            ...$this->forbidden($manifest, 'require-dev', [...$rule['require'], ...$rule['require-dev']]),
        ];
    }

    /**
     * @return array{require: list<string>, require-dev: list<string>}
     */
    private function ruleFor(string $package): array
    {
        foreach ($this->rules as $pattern => $rule) {
            if (fnmatch($pattern, $package)) {
                return $rule;
            }
        }

        throw new RuntimeException(
            'No dependency rule for package "' . $package . '". Add its package type to config/boundaries.php.',
        );
    }

    /**
     * @param array<mixed> $manifest
     * @param list<string> $permitted
     * @return list<string>
     */
    private function forbidden(array $manifest, string $section, array $permitted): array
    {
        $requirements = $manifest[$section] ?? [];
        if (!is_array($requirements)) {
            throw new RuntimeException('"' . $section . '" in composer.json must be an object.');
        }
        $violations = [];
        foreach (array_keys($requirements) as $required) {
            if (is_string($required) && $this->isForbidden($required, $permitted)) {
                $violations[] = sprintf('%s: "%s" is not permitted for this package type.', $section, $required);
            }
        }

        return $violations;
    }

    /**
     * @param list<string> $permitted
     */
    private function isForbidden(string $required, array $permitted): bool
    {
        if (!str_starts_with($required, self::VENDOR)) {
            return false;
        }
        $package = substr($required, strlen(self::VENDOR));

        return array_filter($permitted, static fn (string $pattern): bool => fnmatch($pattern, $package)) === [];
    }
}
