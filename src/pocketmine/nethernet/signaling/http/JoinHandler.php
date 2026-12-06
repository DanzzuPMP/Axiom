<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\signaling\http;

use pocketmine\nethernet\info\ServerInfoCodec;
use pocketmine\nethernet\info\ServerInfoProvider;
use pocketmine\nethernet\negotiation\Negotiation;
use pocketmine\nethernet\negotiation\NegotiationException;
use pocketmine\nethernet\negotiation\Negotiator;
use pocketmine\nethernet\protocol\ErrorCode;
use pocketmine\nethernet\utils\AddressBlockList;
use pocketmine\nethernet\utils\InternetAddress;
use pocketmine\network\NetworkDebugger;
use function preg_match;
use function rawurldecode;
use function str_starts_with;
use function strcmp;
use function strlen;
use function substr;

final class JoinHandler{

	private const PATH = "/v1/join";
	private const OFFER_PATH_PREFIX = self::PATH . "/";
	private const JAVA_PACK_PATH = "/axiom-java-pack.zip";
	private const MAX_NETWORK_ID = "18446744073709551615";

	public const CONTENT_TYPE_SDP = "application/sdp";
	public const CONTENT_TYPE_JSON = "application/json";
	private const CONTENT_TYPE_TEXT = "text/plain; charset=utf-8";
	private const CONTENT_TYPE_ZIP = "application/zip";

	public function __construct(
		private readonly Negotiator $negotiator,
		private readonly AddressBlockList $blockList,
		private readonly ?ServerInfoProvider $infoProvider,
		private readonly ?ReverseProxy $reverseProxy,
		private readonly \Logger $logger
	){}

	public function route(HttpRequest $request) : ?string{
		if($request->method === HttpRequest::METHOD_OPTIONS){
			return null;
		}

		$path = $request->getPath();

		if($path === self::JAVA_PACK_PATH){
			if($request->method !== HttpRequest::METHOD_GET && $request->method !== HttpRequest::METHOD_HEAD){
				throw new HttpException(HttpStatus::METHOD_NOT_ALLOWED, "Method not allowed: endpoint only accepts GET or HEAD requests");
			}
			return "__java_pack__";
		}

		if($path === self::PATH || $path === self::OFFER_PATH_PREFIX){
			if($request->method !== HttpRequest::METHOD_GET && $request->method !== HttpRequest::METHOD_HEAD){
				throw new HttpException(HttpStatus::METHOD_NOT_ALLOWED, "Method not allowed: endpoint only accepts GET or HEAD requests");
			}

			return null;
		}

		if(!str_starts_with($path, self::OFFER_PATH_PREFIX)){
			throw new HttpException(HttpStatus::NOT_FOUND, "No such endpoint");
		}
		if($request->method !== HttpRequest::METHOD_POST){
			throw new HttpException(HttpStatus::METHOD_NOT_ALLOWED, "Method not allowed: SDP offers must be submitted via POST");
		}
		if(!$request->hasContentType(self::CONTENT_TYPE_SDP)){
			throw new HttpException(HttpStatus::UNSUPPORTED_MEDIA_TYPE, "Offers must be sent as " . self::CONTENT_TYPE_SDP);
		}

		$networkId = rawurldecode(substr($path, strlen(self::OFFER_PATH_PREFIX)));
		if($networkId === ""){
			throw new HttpException(HttpStatus::NOT_FOUND, "No NetworkID in the request path");
		}
		if(strlen($networkId) > HttpSignaling::MAX_NETWORK_ID_LENGTH){
			throw new HttpException(HttpStatus::URI_TOO_LONG, "NetworkID is longer than " . HttpSignaling::MAX_NETWORK_ID_LENGTH . " bytes");
		}
		if(preg_match('/^\d{1,20}\z/', $networkId) !== 1 || (strlen($networkId) === 20 && strcmp($networkId, self::MAX_NETWORK_ID) > 0)){
			throw new HttpException(HttpStatus::BAD_REQUEST, "NetworkID must be an unsigned 64-bit integer");
		}

		return $networkId;
	}

	public function handle(HttpRequest $request, string $body, ?InternetAddress $peerAddress) : HttpResponse|Negotiation|null{
		if($request->method === HttpRequest::METHOD_OPTIONS){
			return new HttpResponse(HttpStatus::NO_CONTENT);
		}

		$networkId = $this->route($request);

		$clientAddress = $peerAddress?->ip;
		if($clientAddress !== null && $this->reverseProxy !== null && $this->reverseProxy->trusts($clientAddress)){
			$clientAddress = $this->reverseProxy->clientAddress($request);
			
			if($clientAddress === null && $networkId !== null){
				$this->logger->warning("Refused an offer from trusted proxy $peerAddress without a usable " . $this->reverseProxy->getHeader() . " header");

				throw new HttpException(HttpStatus::BAD_REQUEST, "No client address in the " . $this->reverseProxy->getHeader() . " header");
			}
		}
		if($clientAddress !== null && $this->blockList->isBlocked($clientAddress)){
			$this->logger->debug(($peerAddress?->toString() ?? "unknown") . ": dropped a request from $clientAddress, which is blocked");

			return null;
		}

		if($networkId === "__java_pack__"){
			$bytes = \Axiom\Java\JavaResourcePackManager::getLocalPackBytes();
			if($bytes === null){
				throw new HttpException(HttpStatus::NOT_FOUND, "No local Java resource pack configured");
			}
			return new HttpResponse(HttpStatus::OK, $bytes, self::CONTENT_TYPE_ZIP);
		}

		if($networkId === null){
			if(NetworkDebugger::isEnabled()){
				NetworkDebugger::log("HTTP-SIGNALING", "GET /v1/join probe from " . ($peerAddress?->toString() ?? "unknown"));
			}
			return $this->probe();
		}

		if(NetworkDebugger::isEnabled()){
			NetworkDebugger::log("HTTP-SIGNALING", "POST /v1/join/$networkId offer from " . ($peerAddress?->toString() ?? "unknown") . " (" . strlen($body) . " bytes)");
		}

		try{
			return $this->negotiator->beginNegotiation($body, $networkId, peerAddress: $clientAddress);
		}catch(NegotiationException $e){
			$this->logger->debug("Refused an offer: " . $e->getMessage());
			if(NetworkDebugger::isEnabled()){
				NetworkDebugger::log("NETHERNET-REJECT", "Refused offer for $networkId: " . $e->getMessage() . " (code " . $e->getErrorCode()->name . ")");
			}

			return self::failure($e->getErrorCode());
		}
	}

	private static function failure(ErrorCode $code) : HttpResponse{
		return new HttpResponse(HttpStatus::INTERNAL_SERVER_ERROR, (string) $code->value, self::CONTENT_TYPE_TEXT);
	}

	private function probe() : HttpResponse{
		$info = $this->infoProvider?->getServerInfo();
		if($info !== null){
			try{
				return new HttpResponse(HttpStatus::OK, ServerInfoCodec::encodeJson($info), self::CONTENT_TYPE_JSON);
			}catch(\JsonException $e){
				$this->logger->debug("Could not build the server status: " . $e->getMessage());
			}
		}

		/* A host with nothing to say yet still has to read as a host that speaks NetherNet. */
		return new HttpResponse(HttpStatus::OK);
	}

	public function respondTo(Negotiation $negotiation) : ?HttpResponse{
		$answer = $negotiation->getAnswer();
		if($answer !== null){
			if(NetworkDebugger::isEnabled()){
				NetworkDebugger::log("HTTP-SIGNALING", "Sending SDP Answer to " . $negotiation->getNetworkId() . " (" . strlen($answer) . " bytes)");
			}
			return new HttpResponse(HttpStatus::OK, $answer, self::CONTENT_TYPE_SDP);
		}
		if($negotiation->isFailed()){
			$reason = $negotiation->getFailureReason() ?? "no reason given";
			$this->logger->debug("Negotiation failed: " . $reason);
			if(NetworkDebugger::isEnabled()){
				NetworkDebugger::log("NETHERNET-FAIL", "Negotiation failed for " . $negotiation->getNetworkId() . ": " . $reason . " (code " . $negotiation->getFailureCode()->name . ")");
			}

			return self::failure($negotiation->getFailureCode());
		}

		return null;
	}
}
