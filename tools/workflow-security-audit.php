<?php

declare(strict_types=1);

/**
 * Checks that the uses: references written in the GitHub Actions workflows are pinned.
 *
 * Reads the .yml and .yaml files in .github/workflows under the current directory and reports every reference
 * it sees that could change without a commit to this repository: an action or reusable workflow that is not
 * pinned to a 40-character commit SHA with a version comment, or a docker:// image that is not pinned by its
 * sha256 digest.
 *
 * The check reads lines, not YAML. It sees a reference where the word uses is followed by a colon on one line,
 * and reports any such line it cannot read. A key spelled another way, such as an explicit ? key, an escape in a
 * quoted key or an alias used as a key, is not seen.
 *
 * It only reads files. It opens no connection, starts no process and writes nothing, so it proves that a
 * reference is pinned, not that the SHA is the version its comment names; Dependabot keeps the pins current.
 */
final class WorkflowSecurityAudit
{
    private const string COMMENT = '/^\s*#/';

    private const string COMMIT = '/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+(?:\/[^@\s]+)?@[0-9a-f]{40}$/';

    private const string DIGEST = '/^docker:\/\/[^@\s]+@sha256:[0-9a-f]{64}$/';

    private const string DIRECTORY = '.github/workflows';

    private const string READABLE = '/^\s*(?:-\s+)?uses:\s+([\'"]?)([^\s\'"#]+)\1(?:\s+#\s*(.*?))?\s*$/';

    private const string USAGE = <<<'TEXT'
        Usage: php tools/workflow-security-audit.php [--help]

        Checks that the uses: references written in the workflow files in .github/workflows are pinned:
        an action or reusable workflow to a 40-character commit SHA followed by a version comment, a
        docker:// image to a sha256 digest. A workflow file is any file there whose name ends in .yml or
        .yaml, whatever its case, dot-prefixed ones included. It reads the workflow files and nothing else.

        Exit codes: 0 no problem, 1 at least one problem or nothing to check, 2 an unknown argument.

        TEXT;

    private const string USES = '/\buses\b[\'"]?\s*:/';

    private const string VERSION = '/^v?\d+(?:\.\d+)*(?:[-+][0-9A-Za-z.-]+)?$/';

    private const string WORKFLOW = '/\.ya?ml$/i';

    /**
     * Runs the check and returns the process exit code.
     *
     * @param  list<string> $arguments The command-line arguments after the script name
     * @return int          0 when every reference is pinned, 1 for a problem or nothing to check, 2 for a bad argument
     */
    public function run(array $arguments): int
    {
        if ([] !== array_diff($arguments, ['--help'])) {
            fwrite(STDERR, self::USAGE);

            return 2;
        }

        if ([] !== $arguments) {
            echo self::USAGE;

            return 0;
        }

        if (! is_dir(self::DIRECTORY)) {
            echo 'No workflow directory at ' . self::DIRECTORY . ".\n";

            return 1;
        }

        $files = $this->workflowFiles();

        if ([] === $files) {
            echo 'No workflow files in ' . self::DIRECTORY . ".\n";

            return 1;
        }

        $references = 0;
        $problems = [];

        foreach ($files as $file) {
            $lines = $this->readLines($file);

            if (null === $lines) {
                $problems[] = $file . ': cannot read this file';

                continue;
            }

            foreach ($lines as $index => $line) {
                if (1 === preg_match(self::COMMENT, $line) || 1 !== preg_match(self::USES, $line)) {
                    continue;
                }

                ++$references;
                $problem = $this->problemWith($line);

                if (null !== $problem) {
                    $problems[] = sprintf('%s:%d: %s: %s', $file, $index + 1, $problem, trim($line));
                }
            }
        }

        foreach ($problems as $problem) {
            echo $problem, "\n";
        }

        printf(
            "Checked %d references in %d workflow files: %d problems.\n",
            $references,
            count($files),
            count($problems),
        );

        return [] === $problems ? 0 : 1;
    }

    /**
     * Names what is wrong with a uses line, or returns null when its reference is pinned.
     *
     * @param  string      $line A workflow line that is not a comment and contains uses followed by a colon
     * @return string|null The problem, or null when the line passes
     */
    private function problemWith(string $line): ?string
    {
        if (1 !== preg_match(self::READABLE, $line, $matches)) {
            return 'cannot read this uses line';
        }

        $reference = $matches[2];
        $comment = $matches[3] ?? '';

        return match (true) {
            str_starts_with($reference, './') => null,
            str_starts_with($reference, 'docker://') => 1 === preg_match(self::DIGEST, $reference)
                ? null
                : 'image not pinned by digest',
            1 !== preg_match(self::COMMIT, $reference) => 'not pinned to a commit SHA',
            1 !== preg_match(self::VERSION, $comment) => 'no version comment',
            default => null,
        };
    }

    /**
     * Reads a workflow file as lines, or returns null when it is not a readable file.
     *
     * @param  string            $file The path of the workflow file
     * @return list<string>|null The lines of the file, without their line endings
     */
    private function readLines(string $file): ?array
    {
        if (! is_file($file) || ! is_readable($file)) {
            return null;
        }

        $content = file_get_contents($file);

        if (false === $content) {
            return null;
        }

        $lines = preg_split('/\r\n|\n|\r/', $content);

        return false === $lines ? null : $lines;
    }

    /**
     * Lists the entries of the workflow directory named like a workflow file, sorted by path.
     *
     * The name decides, whatever its case or prefix, so an entry that is not a readable file is still reported.
     *
     * @return list<string> The paths of the entries whose name ends in .yml or .yaml
     */
    private function workflowFiles(): array
    {
        $names = scandir(self::DIRECTORY);
        $files = [];

        foreach (false === $names ? [] : $names as $name) {
            if (1 === preg_match(self::WORKFLOW, $name)) {
                $files[] = self::DIRECTORY . '/' . $name;
            }
        }

        sort($files);

        return $files;
    }
}

if ('cli' === PHP_SAPI && isset($argv[0]) && realpath($argv[0]) === __FILE__) {
    exit((new WorkflowSecurityAudit())->run(array_values(array_slice($argv, 1))));
}
