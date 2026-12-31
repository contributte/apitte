<?php declare(strict_types = 1);

namespace Tests\Fixtures\ResponseEntity;

class GenericEntity
{

	/** @var list<int> */
	public array $listOfInt;

	/** @var array<SinglePropertyEntity> */
	public array $arrayOfObjects;

	/** @var array<string, SinglePropertyEntity> Description */
	public array $mapWithSpace;

	/** @var array<string, int|string> */
	public array $mapOfUnion;

	/** @var array<string, list<int>> */
	public array $nestedMap;

	/**
	 * @var array<
	 *     string,
	 *     int
	 * >
	 */
	public array $multiline;

	/** @var non-empty-string */
	public $nonEmptyString; // phpcs:ignore

	/** @var positive-int */
	public $positiveInt; // phpcs:ignore

	/** @var list<int<0, max>> */
	public array $listOfIntRange;

	/** @var int<-10, 10> */
	public $intRange; // phpcs:ignore

	/** @var list<string>|null */
	public ?array $nullableList;

	/** @var list<GenericEntity> */
	public array $listOfSelf;

	/** @var array<string, GenericEntity> */
	public array $mapOfSelf;

	/** @var list<GenericEntityItem> */
	public array $listOfItems;

	/** @var list<self> */
	public array $listOfSelfKeyword;

	/** @var int Number of items */
	public $described; // phpcs:ignore

	// phpcs:ignore
	/** @var */
	public array $withoutType;

}
