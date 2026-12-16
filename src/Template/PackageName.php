<?php

declare(strict_types=1);

namespace OxidNova\Quality\Template;

use InvalidArgumentException;

/**
 * The name of an oxid-nova package without the vendor prefix, for example "domain-catalog".
 */
final readonly class PackageName
{
    /** Package families that have their own namespace level: "domain-catalog" is OxidNova\Domain\Catalog. */
    private const array FAMILIES = ['domain', 'plugin'];

    public function __construct(public string $value)
    {
        if (preg_match('/^[a-z][a-z0-9]*(-[a-z0-9]+)*$/', $value) !== 1) {
            throw new InvalidArgumentException(
                'Invalid package name "' . $value . '". Give the name without the vendor, in lower case with hyphens.',
            );
        }
    }

    public function namespace(): string
    {
        $words = explode('-', $this->value);
        $levels = ['OxidNova'];
        if (count($words) > 1 && in_array($words[0], self::FAMILIES, true)) {
            $levels[] = ucfirst((string) array_shift($words));
        }
        $levels[] = implode('', array_map(ucfirst(...), $words));

        return implode('\\', $levels);
    }
}
