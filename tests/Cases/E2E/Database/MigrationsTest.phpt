<?php declare(strict_types = 1);

use Contributte\Tester\Toolkit;
use Database\Migrations\Version20230704101513;
use Database\Migrations\Version20230704101939;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\MariaDBPlatform;
use Doctrine\DBAL\Platforms\MySQL84Platform;
use Doctrine\DBAL\Platforms\PostgreSQL120Platform;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\Schema\AbstractSchemaManager;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Doctrine\Migrations\Exception\SkipMigration;
use Psr\Log\NullLogger;
use Tester\Assert;

require_once __DIR__ . '/../../../bootstrap.php';

/**
 * @param class-string<AbstractMigration> $migration
 */
function createMigration(string $migration, AbstractPlatform $platform): AbstractMigration
{
	$connection = Mockery::mock(Connection::class);
	$connection->shouldReceive('getDatabasePlatform')->andReturn($platform);
	$connection->shouldReceive('createSchemaManager')->andReturn(Mockery::mock(AbstractSchemaManager::class));

	return new $migration($connection, new NullLogger());
}

// Migrations are executed on their platforms
Toolkit::test(function (): void {
	$cases = [
		[Version20230704101513::class, new PostgreSQL120Platform()],
		[Version20230704101939::class, new MySQL84Platform()],
		[Version20230704101939::class, new MariaDBPlatform()],
	];

	foreach ($cases as [$class, $platform]) {
		$migration = createMigration($class, $platform);
		$migration->up(new Schema());

		Assert::notSame([], $migration->getSql(), $class . ' on ' . $platform::class);
	}

	Mockery::close();
});

// Migrations are skipped on other platforms
Toolkit::test(function (): void {
	foreach ([Version20230704101513::class, Version20230704101939::class] as $class) {
		Assert::exception(
			static fn () => createMigration($class, new SQLitePlatform())->up(new Schema()),
			SkipMigration::class
		);
	}

	Mockery::close();
});
