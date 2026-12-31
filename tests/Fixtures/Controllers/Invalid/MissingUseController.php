<?php declare(strict_types = 1);

namespace Tests\Fixtures\Controllers\Invalid;

use Tests\Fixtures\Controllers\ApiV1Controller;

final class MissingUseController extends ApiV1Controller
{

	#[Path('/')] // Class is not imported
	public function index(): void
	{
		// Tests
	}

}
