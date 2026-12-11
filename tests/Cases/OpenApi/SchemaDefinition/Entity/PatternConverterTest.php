<?php declare(strict_types = 1);

namespace Tests\Cases\OpenApi\Cases\SchemaDefinition\Entity;

use Apitte\OpenApi\SchemaDefinition\Entity\Constraint\PatternConverter;
use Tester\Assert as TesterAssert;
use Tester\TestCase;

require_once __DIR__ . '/../../../../bootstrap.php';

final class PatternConverterTest extends TestCase
{

	public function testConvert(): void
	{
		$converter = new PatternConverter();

		$converted = [
			// PCRE $ matches before a trailing newline too, unless the D modifier is used
			'/^[a-z]+$/' => '^[a-z]+\n?$',
			'/^[a-z]+$/D' => '^[a-z]+$',
			'/\Aabc\z/' => '^abc$',
			'/^abc\Z/D' => '^abc\n?$',
			// Bracket delimiters
			'{^\d{3}$}D' => '^\d{3}$',
			'(^a(b)$)D' => '^a(b)$',
			'#^a/b$#D' => '^a/b$',
			// Escaped delimiters and punctuation are literals, escaping them is a syntax error with the u flag
			'#^a\#b\-c\_d$#D' => '^a#b-c_d$',
			'/^a\/b\.c$/D' => '^a\/b\.c$',
			'/^[a\-z]$/D' => '^[a\-z]$',
			// Literal brackets and braces must be escaped with the u flag
			'/^[]a]$/D' => '^[\]a]$',
			'/^a]b{c}$/D' => '^a\]b\{c\}$',
			'/^[[a]$/D' => '^[\[a]$',
			'/^a{2,3}?b{2,}$/D' => '^a{2,3}?b{2,}$',
			'/^a*[b]+$/D' => '^a*[b]+$',
			'/^(?:a)(?<name>b)(?=c)(?<!d)$/D' => '^(?:a)(?<name>b)(?=c)(?<!d)$',
			'/^\x{41}\x42$/D' => '^\x41\x42$',
			// Dot matches \r and non-ASCII characters are counted as code points only with the u modifier
			'/^a.b$/uD' => '^a[^\n]b$',
			'/^[^a]é$/uD' => '^[^a]é$',
			'/^\p{Lu}\pL+$/uD' => '^\p{Lu}\p{L}+$',
			// \u{} requires the u flag in ECMA-262, so non-ASCII characters are written as they are
			'/^\x{20AC}\xE9$/uD' => '^€é$',
			'/^[\x{100}-\x{200}]$/uD' => '^[Ā-Ȁ]$',
			// The newline cannot be consumed if anything follows the end anchor
			'/^a$|^b$/' => '^a\n?$|^b\n?$',
			'/^a$\n/' => '^a(?=\n?$)\n',
			'/^(a$)/' => '^(a(?=\n?$))',
			'/^a\Z\s/' => '^a(?=\n?$)\s',
		];

		foreach ($converted as $pattern => $expected) {
			TesterAssert::same($expected, $converter->convert($pattern), $pattern);
		}

		$unconvertible = [
			'',
			'abc',
			// Modifiers
			'/^[a-z]+$/i',
			'/^a b$/x',
			'/^a$/m',
			'/^a.b$/s',
			// Unicode-aware classes with the u modifier, bytes without it
			'/^\w+$/u',
			'/^\d$/u',
			'/^\s$/u',
			'/^\bа$/u',
			'/^\S+$/',
			'/^\W$/',
			'/^a.b$/',
			'/^[^a]$/',
			'/^é$/',
			'/^\xE9$/',
			'/^\p{L}$/',
			'/^\p{Han}$/u',
			'/^\p{Yi}$/u',
			'/^\p{Lc}$/u',
			'/^\x{D800}$/u',
			// PCRE-only syntax
			'/^\h+$/',
			'/^\v$/',
			'/^\R$/',
			'/^a\Kb$/',
			'/^\Qa.b\E$/',
			'/^\o{101}$/',
			'/^(a)\g1$/',
			'/^(?<n>a)\k{n}$/',
			'/^(a)\1$/',
			'/^\101$/',
			'/^[[:alpha:]]+$/',
			'/(*UTF8)a/',
			'/^a++$/',
			'/^a{2}+$/',
			'/^(?>a)$/',
			'/^(?i)a$/',
			'/^(?P<name>a)$/',
			'/^(?|a)$/',
			'/^a{,3}$/',
			'/^a{ 2}$/',
			'/^a{2 }$/',
			'/^a{2, 3}$/D',
			'/^[\d-z]$/',
			'/^[a-\d]$/',
			'/^(?=a)*$/',
			'/^*a$/',
			'/^(a$/',
			'/^a)$/',
			'/^[a$/',
		];

		foreach ($unconvertible as $pattern) {
			TesterAssert::null($converter->convert($pattern), $pattern);
		}
	}

}

(new PatternConverterTest())->run();
