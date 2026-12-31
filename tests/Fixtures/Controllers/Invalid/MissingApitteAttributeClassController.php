<?php declare(strict_types = 1);

namespace Tests\Fixtures\Controllers\Invalid;

use Apitte\Core\Annotation\Controller\Missing;
use Tests\Fixtures\Controllers\ApiV1Controller;

#[Missing]
final class MissingApitteAttributeClassController extends ApiV1Controller
{

}
