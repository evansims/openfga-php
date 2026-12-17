<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools\Wiki;

use function fclose;
use function proc_close;
use function proc_open;
use function stream_get_contents;

describe('wiki entry', function (): void {
    beforeEach(function (): void {
        $this->runEntry = function (string ...$arguments): array {
            $process = proc_open(
                [PHP_BINARY, '-d', 'display_errors=1', __DIR__ . '/../../../tools/wiki.php', ...$arguments],
                [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['redirect', 1]],
                $pipes,
            );

            expect($process)->toBeResource();

            fclose($pipes[0]);
            $output = (string) stream_get_contents($pipes[1]);
            fclose($pipes[1]);

            return ['exitCode' => proc_close($process), 'output' => $output];
        };
        $this->directory = WikiFixture::repository([
            'Home.md' => "[Intro](Introduction)\n",
            'Introduction.md' => "[Home](Home)\n",
        ]);
    });

    afterEach(function (): void {
        WikiFixture::remove($this->directory);
    });

    it('prints the usage without a command', function (): void {
        $result = ($this->runEntry)();

        expect($result['exitCode'])->toBe(2);
        expect($result['output'])
            ->toContain('php tools/wiki.php build <directory>')
            ->toContain('php tools/wiki.php check <directory>');
    });

    it('passes built pages whose links all resolve', function (): void {
        $result = ($this->runEntry)('check', $this->directory);

        expect($result['exitCode'])->toBe(0);
        expect($result['output'])->toContain('Checked 2 links in 2 pages: 0 broken.');
    });

    it('lists the broken links and fails', function (): void {
        WikiFixture::remove($this->directory);
        $this->directory = WikiFixture::repository(['Home.md' => "[Gone](Gone)\n"]);

        $result = ($this->runEntry)('check', $this->directory);

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])
            ->toContain('Home.md: Gone does not name a page')
            ->toContain('Checked 1 links in 1 pages: 1 broken.');
    });
});
