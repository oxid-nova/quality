<?php

declare(strict_types=1);

namespace OxidNova\Quality\Gate;

use OxidNova\Quality\Boundaries\DependencyRules;
use OxidNova\Quality\ProcessRunner;
use OxidNova\Quality\Project;
use OxidNova\Quality\TestSuites;
use RuntimeException;

/**
 * All gates, in the order in which the gate script runs them.
 */
final readonly class GateCatalog
{
    public function __construct(private string $configDirectory, private ProcessRunner $runner)
    {
    }

    /**
     * @return list<Gate>
     */
    public function gates(): array
    {
        return [
            $this->command('phpcs', $this->phpcs(...)),
            $this->command('phpstan', $this->phpstan(...)),
            $this->command('phpmd', $this->phpmd(...)),
            new SuppressionGate($this->lines('suppression-markers.txt')),
            $this->command('dead-code', $this->deadCode(...)),
            new BoundariesGate(DependencyRules::fromFile($this->configDirectory . '/boundaries.php')),
            $this->command('gitleaks', $this->gitleaks(...)),
            $this->command('unit', fn (Project $project): array => $this->phpunit($project, 'Unit')),
            $this->command('integration', fn (Project $project): array => $this->phpunit($project, 'Integration')),
        ];
    }

    /**
     * @param callable(Project): list<list<string>> $commands
     */
    private function command(string $name, callable $commands): Gate
    {
        return new CommandGate($name, $commands(...), $this->runner);
    }

    /**
     * @return list<list<string>>
     */
    private function phpcs(Project $project): array
    {
        $standard = '--standard=' . $this->configDirectory . '/phpcs.xml';

        return [[$project->tool('phpcs'), $standard, '--extensions=php', ...$project->analysedPaths()]];
    }

    /**
     * @return list<list<string>>
     */
    private function phpstan(Project $project): array
    {
        return [[
            $project->tool('phpstan'),
            'analyse',
            '--no-progress',
            '--configuration=' . $this->configDirectory . '/phpstan.neon',
            '--autoload-file=' . $project->autoloadFile(),
            ...$project->analysedPaths(),
        ]];
    }

    /**
     * @return list<list<string>>
     */
    private function phpmd(Project $project): array
    {
        if ($project->directories('src') === []) {
            return [];
        }

        // PHPMD 2.15 raises deprecation notices on PHP 8.4 and later; they are not findings.
        $php = [PHP_BINARY, '-d', 'error_reporting=' . (E_ALL & ~E_DEPRECATED)];

        return [[...$php, $project->tool('phpmd'), 'src', 'text', $this->configDirectory . '/phpmd.xml']];
    }

    /**
     * Tests are not a usage source: only the production code and the entry points of the package are analysed.
     * The container dump of the package, if it has one, shows the calls that a service container makes.
     *
     * @return list<list<string>>
     */
    private function deadCode(Project $project): array
    {
        $paths = [...$project->directories('src'), ...$project->entryPoints()];
        if ($paths === []) {
            return [];
        }
        $script = $project->containerDumpScript();
        $dump = sys_get_temp_dir() . '/oxid-nova-container-' . hash('xxh3', $project->root) . '.xml';
        $analysis = [
            $project->tool('phpstan'),
            'analyse',
            '--no-progress',
            '--configuration=' . $this->deadCodeConfiguration($project, $script === null ? null : $dump),
            '--autoload-file=' . $project->autoloadFile(),
            ...$paths,
        ];

        return $script === null ? [$analysis] : [[PHP_BINARY, $script, $dump], $analysis];
    }

    /**
     * The rule file of the detector is in the vendor directory of the project, so the include path is not fixed.
     */
    private function deadCodeConfiguration(Project $project, ?string $containerDump): string
    {
        $rules = $project->vendorPath('shipmonk/dead-code-detector/rules.neon');
        $content = "includes:\n    - {$rules}\nparameters:\n    customRulesetUsed: true\n";
        if ($containerDump !== null) {
            $content .= "    shipmonkDeadCode:\n        usageProviders:\n            symfony:\n"
                . "                containerXmlPaths:\n                    - {$containerDump}\n";
        }
        $file = sys_get_temp_dir() . '/oxid-nova-dead-code-' . hash('xxh3', $content) . '.neon';
        if (file_put_contents($file, $content) === false) {
            throw new RuntimeException('Cannot write ' . $file);
        }

        return $file;
    }

    /**
     * The history, the changes that are staged and the changes that are not staged.
     *
     * @return list<list<string>>
     */
    private function gitleaks(Project $project): array
    {
        $scan = ['gitleaks', 'git', '--no-banner', '--redact', '--log-level=warn'];

        return [
            [...$scan, $project->root],
            [...$scan, '--pre-commit', $project->root],
            [...$scan, '--pre-commit', '--staged', $project->root],
        ];
    }

    /**
     * A suite without a test passes. A suite that the package does not define is a failure: a wrong name
     * in the configuration must not read as "all tests passed".
     *
     * @return list<list<string>>
     */
    private function phpunit(Project $project, string $suite): array
    {
        if (!(new TestSuites($project->root))->defines($suite)) {
            throw new RuntimeException('The PHPUnit configuration does not define the test suite "' . $suite . '".');
        }

        return [[
            $project->tool('phpunit'),
            '--testsuite',
            $suite,
            '--no-progress',
            '--do-not-fail-on-empty-test-suite',
        ]];
    }

    /**
     * @return list<string>
     */
    private function lines(string $configFile): array
    {
        $lines = file($this->configDirectory . '/' . $configFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            throw new RuntimeException('Cannot read ' . $configFile);
        }

        return $lines;
    }
}
