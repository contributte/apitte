<?php declare(strict_types = 1);

namespace Tests\Fixtures\Controllers\Inheritance;

use Apitte\Core\Annotation\Controller\Path;
use Apitte\Core\Annotation\Controller\Tag;

#[Path('/child')]
#[Tag('Child')]
class ChildController extends ParentController
{

}
