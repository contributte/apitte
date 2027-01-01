<?php declare(strict_types = 1);

namespace Apitte\OpenApi\SchemaDefinition\Entity\Constraint;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Describes formats and patterns of strings
 *
 * Formats of normalized values (e.g. trimmed) cannot be described. Validators skip empty strings, patterns allow them
 * unless the constraints reject them (e.g. NotBlank), formats are only annotations by default.
 */
class FormatDescriber implements IConstraintDescriber
{

	private const ULID_PATTERN = '^[0-7][0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{25}$';

	private const MAC_ADDRESS_PATTERN = '^(?:[0-9A-Fa-f]{2}[:-]){5}[0-9A-Fa-f]{2}$|^[0-9A-Fa-f]{4}\.[0-9A-Fa-f]{4}\.[0-9A-Fa-f]{4}$';

	private const WEEK_PATTERN = '^\d{4}-W\d{2}$';

	// The value is uppercased before it is validated
	private const ISIN_PATTERN = '^[A-Za-z]{2}[A-Za-z0-9]{9}[0-9]$';

	public function __construct(
		private readonly PatternConverter $patternConverter = new PatternConverter(),
	)
	{
	}

	/**
	 * @param mixed[] $schema
	 * @return mixed[]
	 */
	public function describe(array $schema, Constraint $constraint): array
	{
		return match (true) {
			$constraint instanceof Assert\Regex => $this->describeRegex($schema, $constraint),
			// Other modes (html5 or loose) accept addresses invalid by RFC 5321 (e.g. a..b@example.com)
			$constraint instanceof Assert\Email => $constraint->normalizer === null && $constraint->mode === Assert\Email::VALIDATION_MODE_STRICT
				? [...$schema, 'format' => 'email']
				: $schema,
			// Non-strict UUIDs may contain braces, an URN prefix or no dashes
			$constraint instanceof Assert\Uuid => $constraint->normalizer === null && $constraint->strict
				? [...$schema, 'format' => 'uuid']
				: $schema,
			$constraint instanceof Assert\Ip => $this->describeIp($schema, $constraint),
			$constraint instanceof Assert\Date => [...$schema, 'format' => 'date'],
			// Formats are available since symfony/validator 7.2, older versions accept only the base 32 format
			// @phpstan-ignore function.alreadyNarrowedType
			$constraint instanceof Assert\Ulid => !property_exists($constraint, 'format') || $constraint->format === 'base32'
				? Schema::withPattern($schema, self::ULID_PATTERN)
				: $schema,
			$constraint instanceof Assert\MacAddress => $constraint->normalizer === null
				? Schema::withPattern($schema, self::MAC_ADDRESS_PATTERN)
				: $schema,
			$constraint instanceof Assert\Week => Schema::withPattern($schema, self::WEEK_PATTERN),
			$constraint instanceof Assert\Isin => Schema::withPattern($schema, self::ISIN_PATTERN),
			$constraint instanceof Assert\Country => Schema::withPattern($schema, $constraint->alpha3 ? '^[A-Z]{3}$' : '^[A-Z]{2}$'),
			$constraint instanceof Assert\Currency => Schema::withPattern($schema, '^[A-Z]{3}$'),
			default => $schema,
		};
	}

	/**
	 * @param mixed[] $schema
	 * @return mixed[]
	 */
	private function describeRegex(array $schema, Assert\Regex $constraint): array
	{
		if (!$constraint->match || $constraint->pattern === null || $constraint->normalizer !== null) {
			return $schema;
		}

		$pattern = $this->patternConverter->convert($constraint->pattern);

		return $pattern !== null
			? Schema::withPattern($schema, $pattern, preg_match($constraint->pattern, '') === 1)
			: $schema;
	}

	/**
	 * @param mixed[] $schema
	 * @return mixed[]
	 */
	private function describeIp(array $schema, Assert\Ip $constraint): array
	{
		return match (true) {
			$constraint->normalizer !== null => $schema,
			str_starts_with($constraint->version, Assert\Ip::V4) => [...$schema, 'format' => 'ipv4'],
			str_starts_with($constraint->version, Assert\Ip::V6) => [...$schema, 'format' => 'ipv6'],
			default => Schema::withAnyOf($schema, [['format' => 'ipv4'], ['format' => 'ipv6']]),
		};
	}

}
