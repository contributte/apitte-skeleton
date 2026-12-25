<?php declare(strict_types = 1);

use Apitte\Core\Exception\Api\ClientErrorException;
use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Router\IRouter;
use App\Bootstrap;
use App\Module\V1\UsersController;
use Contributte\Psr7\Psr7ServerRequestFactory;
use Contributte\Tester\Toolkit;
use Tester\Assert;

require_once __DIR__ . '/../../../bootstrap.php';

/**
 * @param array<string, string|string[]> $query
 */
function matchRequest(string $path, array $query = []): ApiRequest
{
	$router = Bootstrap::boot()->createContainer()->getByType(IRouter::class);
	$request = Psr7ServerRequestFactory::fromSuperGlobal()
		->withNewUri('http://localhost' . $path)
		->withQueryParams($query);

	$matched = $router->match(new ApiRequest($request));
	Assert::notNull($matched);

	return $matched;
}

// Query parameters are passed to endpoints
Toolkit::test(function (): void {
	$request = matchRequest('/api/v1/users', ['limit' => '2', 'offset' => '5']);
	Assert::same('2', $request->getParameter('limit'));
	Assert::same('5', $request->getParameter('offset'));

	$request = matchRequest('/api/v1/users/email', ['email' => 'felix@nette.org']);
	Assert::same('felix@nette.org', $request->getParameter('email'));

	$request = matchRequest('/api/v1/users/12');
	Assert::same('12', $request->getParameter('id'));
});

// Invalid pagination is rejected
Toolkit::test(function (): void {
	$controller = Bootstrap::boot()->createContainer()->getByType(UsersController::class);

	foreach ([['limit' => '0'], ['limit' => '101'], ['limit' => 'abc'], ['limit' => ['1']], ['offset' => '-5'], ['offset' => '1.5']] as $query) {
		$request = matchRequest('/api/v1/users', $query);

		Assert::exception(
			static fn () => $controller->index($request),
			ClientErrorException::class,
			null,
			400
		);
	}
});
