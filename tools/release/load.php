<?php

declare(strict_types=1);

/**
 * Loads the release tool's classes for the entry point and the tests.
 */

require_once __DIR__ . '/ReleaseFiles.php';

require_once __DIR__ . '/CommandRunner.php';

require_once __DIR__ . '/Console.php';

require_once __DIR__ . '/Pause.php';

require_once __DIR__ . '/PrepareRelease.php';

require_once __DIR__ . '/TagRelease.php';
