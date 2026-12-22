<?php declare(strict_types = 1);

namespace Apitte\Negotiation\Transformer;

use Apitte\Core\Exception\ApiException;
use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Http\ApiResponse;
use GuzzleHttp\Psr7\Utils;
use RuntimeException;

class CsvTransformer extends AbstractTransformer
{

	/**
	 * Has default value, because descendants may not call the parent constructor
	 */
	private bool $escapeFormulas = true;

	/**
	 * @param bool $escapeFormulas Prefix text values, which spreadsheet applications evaluate as formulas, with an apostrophe
	 */
	public function __construct(bool $escapeFormulas = true)
	{
		$this->escapeFormulas = $escapeFormulas;
	}

	/**
	 * Encode given data for response
	 *
	 * @param mixed[] $context
	 */
	public function transform(ApiRequest $request, ApiResponse $response, array $context = []): ApiResponse
	{
		if (isset($context['exception'])) {
			return $this->transformException($context['exception'], $request, $response);
		}

		return $this->transformResponse($request, $response);
	}

	protected function transformException(ApiException $exception, ApiRequest $request, ApiResponse $response): ApiResponse
	{
		$content = sprintf('Exception occurred with message "%s"', $exception->getMessage());
		// Body written before the exception (shared stream of the response) must not be sent with the error
		$response = $response->withBody(Utils::streamFor($content));

		// Setup content type
		return $response
			->withStatus($exception->getCode())
			->withHeader('Content-Type', 'text/plain');
	}

	protected function transformResponse(ApiRequest $request, ApiResponse $response): ApiResponse
	{
		$content = $this->convert($this->getEntity($response)->getData());
		$response->getBody()->write($content);

		// Setup content type
		return $response
			->withHeader('Content-Type', 'text/plain');
	}

	/**
	 * Prevent CSV (formula) injection: spreadsheet applications evaluate a cell starting with
	 * one of these characters as a formula, so text cell is prefixed with an apostrophe
	 *
	 * Numbers (e.g. -5 or +1.5) are kept as they are.
	 */
	protected function escapeFormula(mixed $value): mixed
	{
		if (!$this->escapeFormulas || !is_string($value) || $value === '' || is_numeric($value)) {
			return $value;
		}

		return in_array($value[0], ['=', '+', '-', '@', "\t", "\r", "\n"], true) ? "'" . $value : $value;
	}

	/**
	 * @param mixed[][] $rows
	 */
	private function convert(array $rows, string $delimiter = ',', string $enclosure = '"', string $escape = ''): string
	{
		$fp = fopen('php://temp', 'r+');

		if ($fp === false) {
			throw new RuntimeException('IO exception');
		}

		foreach ($rows as $row) {
			foreach ($row as $item) {
				if (!is_scalar($item)) {
					return 'CSV need flat array';
				}
			}

			fputcsv($fp, array_map($this->escapeFormula(...), $row), $delimiter, $enclosure, $escape);
		}

		rewind($fp);
		$data = fread($fp, 1048576);
		fclose($fp);

		return rtrim((string) $data, "\n");
	}

}
