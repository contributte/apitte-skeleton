<?php declare(strict_types = 1);

use Apitte\Core\Handler\IHandler;
use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Http\ApiResponse;
use Apitte\Core\Http\RequestAttributes;
use Apitte\Core\Router\IRouter;
use Apitte\Core\Schema\Endpoint;
use Apitte\Core\Schema\EndpointHandler;
use Apitte\Core\Schema\EndpointRequestBody;
use App\Bootstrap;
use App\Domain\Api\Request\CreateUserReqDto;
use App\Model\Api\Dispatcher\JsonDispatcher;
use Contributte\Psr7\Psr7ResponseFactory;
use Contributte\Psr7\Psr7ServerRequestFactory;
use Contributte\Tester\Toolkit;
use GuzzleHttp\Psr7\Utils;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Tester\Assert;

require_once __DIR__ . '/../../../bootstrap.php';

function dispatch(string $body): ApiResponse
{
	$container = Bootstrap::boot()->createContainer();

	$requestBody = new EndpointRequestBody();
	$requestBody->setEntity(CreateUserReqDto::class);

	$endpoint = new Endpoint(new EndpointHandler('Handler', 'create'));
	$endpoint->setRequestBody($requestBody);

	$router = new class ($endpoint) implements IRouter {

		public function __construct(private Endpoint $endpoint)
		{
		}

		public function match(ApiRequest $request): ApiRequest
		{
			return $request->withAttribute(RequestAttributes::ATTR_ENDPOINT, $this->endpoint);
		}

	};

	$handler = new class implements IHandler {

		public function handle(ApiRequest $request, ApiResponse $response): mixed
		{
			/** @var CreateUserReqDto $dto */
			$dto = $request->getParsedBody();

			return ['email' => $dto->email];
		}

	};

	$dispatcher = new JsonDispatcher(
		$router,
		$handler,
		$container->getByType(SerializerInterface::class),
		$container->getByType(ValidatorInterface::class),
	);

	$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal()->withBody(Utils::streamFor($body)));

	return $dispatcher->dispatch($request, new ApiResponse(Psr7ResponseFactory::fromGlobal()));
}

// Valid request body
Toolkit::test(function (): void {
	$response = dispatch('{"email":"felix@nette.org","name":"Felix","surname":"Felicis","username":"felix"}');

	Assert::same(200, $response->getStatusCode());
	Assert::same('{"email":"felix@nette.org"}', (string) $response->getBody());
});

// Request body is validated
Toolkit::test(function (): void {
	$response = dispatch('{"email":"invalid","name":"","surname":"Felicis","username":"felix"}');

	Assert::same(422, $response->getStatusCode());
	Assert::contains('"email":["This value is not a valid email address."]', (string) $response->getBody());
	Assert::contains('"name":["This value should not be blank."]', (string) $response->getBody());
});

// Missing property is validated
Toolkit::test(function (): void {
	$response = dispatch('{"name":"Felix","surname":"Felicis","username":"felix"}');

	Assert::same(422, $response->getStatusCode());
	Assert::contains('"email":["This value should not be blank."]', (string) $response->getBody());
});

// Malformed request body is client error
Toolkit::test(function (): void {
	foreach (['not json', '', '{"email":["array"],"name":"Felix","surname":"Felicis","username":"felix"}'] as $body) {
		$response = dispatch($body);

		Assert::same(400, $response->getStatusCode(), $body);
		Assert::contains('Invalid request body', (string) $response->getBody());
	}
});
