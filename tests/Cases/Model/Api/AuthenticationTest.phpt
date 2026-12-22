<?php declare(strict_types = 1);

use App\Domain\User\User;
use App\Domain\User\UserRepository;
use App\Model\Api\Middleware\AuthenticationMiddleware;
use App\Model\Api\Middleware\CORSMiddleware;
use App\Model\Api\Security\TokenAuthenticator;
use App\Model\Database\EntityManagerDecorator;
use Contributte\Middlewares\Security\IAuthenticator;
use Contributte\Psr7\Psr7ResponseFactory;
use Contributte\Psr7\Psr7ServerRequestFactory;
use Contributte\Tester\Toolkit;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Tester\Assert;

require_once __DIR__ . '/../../../bootstrap.php';

// Token in query must be a string
Toolkit::test(function (): void {
	$repository = Mockery::mock(UserRepository::class);
	$repository->shouldReceive('findOneBy')->with(['apikey' => 'secret'])->andReturn(Mockery::mock(User::class));

	$em = Mockery::mock(EntityManagerDecorator::class);
	$em->shouldReceive('getRepository')->andReturn($repository);

	$authenticator = new TokenAuthenticator($em);
	$request = Psr7ServerRequestFactory::fromSuperGlobal();

	Assert::type(User::class, $authenticator->authenticate($request->withQueryParams(['_access_token' => 'secret'])));
	Assert::null($authenticator->authenticate($request->withQueryParams(['_access_token' => ['secret']])));

	Mockery::close();
});

// Only whitelisted paths skip authentication
Toolkit::test(function (): void {
	$authenticator = Mockery::mock(IAuthenticator::class);
	$authenticator->shouldReceive('authenticate')->andReturnNull();

	$middleware = new AuthenticationMiddleware($authenticator);
	$next = static fn (ServerRequestInterface $request, ResponseInterface $response): ResponseInterface => $response->withStatus(204);

	foreach (['/api/public' => 204, '/api/public/v1/openapi/meta' => 204, '/api/publicity' => 401, '/api/v1/users' => 401] as $path => $status) {
		$request = Psr7ServerRequestFactory::fromSuperGlobal()->withNewUri('http://localhost' . $path);
		$response = $middleware($request, Psr7ResponseFactory::fromGlobal(), $next);

		Assert::same($status, $response->getStatusCode(), $path);
	}

	Mockery::close();
});

// Wildcard origin is not allowed with credentials
Toolkit::test(function (): void {
	$request = Psr7ServerRequestFactory::fromSuperGlobal()->withMethod('OPTIONS');
	$response = (new CORSMiddleware())($request, Psr7ResponseFactory::fromGlobal(), static fn () => null);

	Assert::same('*', $response->getHeaderLine('Access-Control-Allow-Origin'));
	Assert::false($response->hasHeader('Access-Control-Allow-Credentials'));
});
