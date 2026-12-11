<?php declare(strict_types = 1);

namespace Tests\Fixtures\ResponseEntity;

use Symfony\Component\Validator\Constraints as Assert;

class ConstrainedAddress
{

	#[Assert\Length(max: 5, groups: ['Default', 'strict'])]
	public string $zip;

}
