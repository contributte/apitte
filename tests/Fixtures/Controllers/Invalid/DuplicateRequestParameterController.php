<?php declare(strict_types = 1);

namespace Tests\Fixtures\Controllers\Invalid;

use Apitte\Core\Annotation\Controller\Path;
use Apitte\Core\Annotation\Controller\RequestParameter;
use Tests\Fixtures\Controllers\ApiV1Controller;

final class DuplicateRequestParameterController extends ApiV1Controller
{

	#[RequestParameter(name: 'id', type: 'int', in: 'path')]
	#[RequestParameter(name: 'id', type: 'string', in: 'header')]
	#[Path(path: '/user/{id}')]
	public function run(): void
	{
		// Tests
	}

}
