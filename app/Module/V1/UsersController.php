<?php declare(strict_types = 1);

namespace App\Module\V1;

use Apitte\Core\Annotation\Controller as Apitte;
use Apitte\Core\Exception\Api\ClientErrorException;
use Apitte\Core\Http\ApiRequest;
use App\Domain\Api\Facade\UsersFacade;
use App\Domain\Api\Response\UserResDto;
use App\Model\Utils\Caster;
use Nette\Http\IResponse;
use Nette\Utils\Validators;

#[Apitte\Path('/users')]
#[Apitte\Tag('Users')]
class UsersController extends BaseV1Controller
{

	private UsersFacade $usersFacade;

	public function __construct(UsersFacade $usersFacade)
	{
		$this->usersFacade = $usersFacade;
	}

	/** @return UserResDto[] */
	#[Apitte\OpenApi('summary: List users.')]
	#[Apitte\Path('/')]
	#[Apitte\Method('GET')]
	#[Apitte\RequestParameter(name: 'limit', type: 'int', in: 'query', required: false, description: 'Max number of users (1-100, default 10)')]
	#[Apitte\RequestParameter(name: 'offset', type: 'int', in: 'query', required: false, description: 'Number of users to skip (default 0)')]
	public function index(ApiRequest $request): array
	{
		$limit = $request->getParameter('limit', 10);
		$offset = $request->getParameter('offset', 0);

		if (!Validators::isNumericInt($limit) || $limit < 1 || $limit > 100) {
			throw ClientErrorException::create()
				->withMessage('Parameter limit must be an integer from 1 to 100')
				->withCode(IResponse::S400_BadRequest);
		}

		if (!Validators::isNumericInt($offset) || $offset < 0) {
			throw ClientErrorException::create()
				->withMessage('Parameter offset must be a non-negative integer')
				->withCode(IResponse::S400_BadRequest);
		}

		return $this->usersFacade->findAll(Caster::toInt($limit), Caster::toInt($offset));
	}

}
