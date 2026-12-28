<?php declare(strict_types = 1);

namespace Tests\Fixtures\Controllers\Invalid;

use Apitte\Core\Annotation\Controller\Missing;
use Tests\Fixtures\Controllers\ApiV1Controller;

final class MissingApitteAttributeController extends ApiV1Controller
{

	#[Missing]
	public function index(): void
	{
		// Tests
	}

}
