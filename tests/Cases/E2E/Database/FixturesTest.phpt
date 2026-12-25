<?php declare(strict_types = 1);

use Contributte\Tester\Toolkit;
use Database\Fixtures\UserFixture;
use Nettrine\Fixtures\Fixture\ContainerAwareInterface;
use Tester\Assert;

require_once __DIR__ . '/../../../bootstrap.php';

// Fixtures can be loaded by nettrine/fixtures
Toolkit::test(function (): void {
	Assert::type(ContainerAwareInterface::class, new UserFixture());
});
