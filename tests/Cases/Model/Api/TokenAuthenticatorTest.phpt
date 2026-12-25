<?php declare(strict_types = 1);

use App\Domain\User\User;
use App\Domain\User\UserRepository;
use App\Model\Api\Security\TokenAuthenticator;
use App\Model\Database\EntityManagerDecorator;
use Contributte\Psr7\Psr7ServerRequestFactory;
use Contributte\Tester\Toolkit;
use Tester\Assert;

require_once __DIR__ . '/../../../bootstrap.php';

// Blocked user is not authenticated
Toolkit::test(function (): void {
	$user = new User('John', 'Doe', 'john@doe.com', 'john', 'hash');

	$repository = Mockery::mock(UserRepository::class);
	$repository->shouldReceive('findOneBy')->with(['apikey' => 'secret'])->andReturn($user);

	$em = Mockery::mock(EntityManagerDecorator::class);
	$em->shouldReceive('getRepository')->andReturn($repository);

	$authenticator = new TokenAuthenticator($em);
	$request = Psr7ServerRequestFactory::fromSuperGlobal()->withHeader('X-Token', 'secret');

	Assert::same($user, $authenticator->authenticate($request));

	$user->activate();
	Assert::same($user, $authenticator->authenticate($request));

	$user->block();
	Assert::null($authenticator->authenticate($request));

	Mockery::close();
});
