<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\signaling\http;

use function strlen;

final class HttpResponse{

	public const HEADER_CONTENT_TYPE = "Content-Type";
	public const HEADER_CONTENT_LENGTH = "Content-Length";
	public const HEADER_CONNECTION = "Connection";
	public const HEADER_LOCATION = "Location";

	public function __construct(
		public readonly HttpStatus $status,
		public readonly string $body = "",
		public readonly ?string $contentType = null,
		public readonly array $headers = []
	){}

	public function encode(bool $omitBody = false) : string{
		$head = "HTTP/1.1 " . $this->status->value . " " . $this->status->getReasonPhrase() . "\r\n";
		if($this->contentType !== null){
			$head .= self::HEADER_CONTENT_TYPE . ": $this->contentType\r\n";
		}
		$head .= "Access-Control-Allow-Origin: *\r\n";
		$head .= "Access-Control-Allow-Methods: GET, POST, OPTIONS\r\n";
		$head .= "Access-Control-Allow-Headers: Content-Type, Range\r\n";
		foreach($this->headers as $name => $value){
			$head .= "$name: $value\r\n";
		}
		$head .= self::HEADER_CONTENT_LENGTH . ": " . strlen($this->body) . "\r\n";
		$head .= self::HEADER_CONNECTION . ": close\r\n\r\n";

		return $head . ($omitBody ? "" : $this->body);
	}
}
