<?php declare(strict_types = 1);

namespace Tests\Fixtures\Controllers\Invalid;

use Tests\Fixtures\Controllers\ApiV1Controller;

#[Path('/users')] // Class is not imported
final class MissingUseClassController extends ApiV1Controller
{

}
