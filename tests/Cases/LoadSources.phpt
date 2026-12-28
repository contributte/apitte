<?php declare(strict_types = 1);

require_once __DIR__ . '/../bootstrap.php';

use Contributte\Tester\Toolkit;
use Nette\Utils\Finder;
use Tester\Assert;

// Load all source files, those never loaded would be missing in the coverage report
Toolkit::test(function (): void {
	$files = Finder::findFiles('*.php')->from(__DIR__ . '/../../src')->collect();

	Assert::true($files !== []);

	foreach ($files as $file) {
		require_once $file->getRealPath();
	}
});
