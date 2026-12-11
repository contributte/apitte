<?php declare(strict_types = 1);

namespace Tests\Fixtures\ResponseEntity;

use Symfony\Component\Validator\Constraints as Assert;

class UnvalidatedConstrainedEntity
{

	public ConstrainedAddress $address;

	#[Assert\Valid]
	public ConstrainedAddress $validAddress;

}
