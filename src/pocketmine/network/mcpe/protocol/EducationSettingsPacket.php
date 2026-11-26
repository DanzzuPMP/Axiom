<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\EducationSettingsAgentCapabilities;
use pocketmine\network\mcpe\protocol\types\EducationSettingsExternalLinkSettings;

class EducationSettingsPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::EDUCATION_SETTINGS_PACKET;

	private $codeBuilderDefaultUri;
	private $codeBuilderTitle;
	private $canResizeCodeBuilder;
	private $disableLegacyTitleBar;
	private $postProcessFilter;
	private $screenshotBorderResourcePath;
	private $agentCapabilities;
	private $codeBuilderOverrideUri;
	private $hasQuiz;
	private $linkSettings;

	public static function create(
		string $codeBuilderDefaultUri,
		string $codeBuilderTitle,
		bool $canResizeCodeBuilder,
		bool $disableLegacyTitleBar,
		string $postProcessFilter,
		string $screenshotBorderResourcePath,
		?EducationSettingsAgentCapabilities $agentCapabilities,
		?string $codeBuilderOverrideUri,
		bool $hasQuiz,
		?EducationSettingsExternalLinkSettings $linkSettings
	) : self{
		$result = new self;
		$result->codeBuilderDefaultUri = $codeBuilderDefaultUri;
		$result->codeBuilderTitle = $codeBuilderTitle;
		$result->canResizeCodeBuilder = $canResizeCodeBuilder;
		$result->disableLegacyTitleBar = $disableLegacyTitleBar;
		$result->postProcessFilter = $postProcessFilter;
		$result->screenshotBorderResourcePath = $screenshotBorderResourcePath;
		$result->agentCapabilities = $agentCapabilities;
		$result->codeBuilderOverrideUri = $codeBuilderOverrideUri;
		$result->hasQuiz = $hasQuiz;
		$result->linkSettings = $linkSettings;
		return $result;
	}

	public function getCodeBuilderDefaultUri() : string{
		return $this->codeBuilderDefaultUri;
	}

	public function getCodeBuilderTitle() : string{
		return $this->codeBuilderTitle;
	}

	public function canResizeCodeBuilder() : bool{
		return $this->canResizeCodeBuilder;
	}

	public function disableLegacyTitleBar() : bool{ return $this->disableLegacyTitleBar; }

	public function getPostProcessFilter() : string{ return $this->postProcessFilter; }

	public function getScreenshotBorderResourcePath() : string{ return $this->screenshotBorderResourcePath; }

	public function getAgentCapabilities() : ?EducationSettingsAgentCapabilities{ return $this->agentCapabilities; }

	public function getCodeBuilderOverrideUri() : ?string{
		return $this->codeBuilderOverrideUri;
	}

	public function getHasQuiz() : bool{
		return $this->hasQuiz;
	}

	public function getLinkSettings() : ?EducationSettingsExternalLinkSettings{ return $this->linkSettings; }

	protected function decodePayload() : void{
		$this->codeBuilderDefaultUri = $this->getString();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_401){
	    	$this->codeBuilderTitle = $this->getString();
	    	$this->canResizeCodeBuilder = $this->getBool();
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_465){
	        	$this->disableLegacyTitleBar = $this->getBool();
	        	$this->postProcessFilter = $this->getString();
	        	$this->screenshotBorderResourcePath = $this->getString();
	        	$this->agentCapabilities = $this->getBool() ? EducationSettingsAgentCapabilities::read($this) : null;
	    	}
	    	if($this->getBool()){
		    	$this->codeBuilderOverrideUri = $this->getString();
	    	}else{
		    	$this->codeBuilderOverrideUri = null;
	    	}
		}
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_385){
	    	$this->hasQuiz = $this->getBool();
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_465){
	    	    $this->linkSettings = $this->getBool() ? EducationSettingsExternalLinkSettings::read($this) : null;
	    	}
		}
	}

	protected function encodePayload() : void{
		$this->putString($this->codeBuilderDefaultUri);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_401){
	    	$this->putString($this->codeBuilderTitle);
            $this->putBool($this->canResizeCodeBuilder);
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_465){
	        	$this->putBool($this->disableLegacyTitleBar);
	        	$this->putString($this->postProcessFilter);
	        	$this->putString($this->screenshotBorderResourcePath);
	        	$agentCapabilities = $this->agentCapabilities;
	        	if($agentCapabilities !== null){
		        	$this->putBool(true);
	        		$agentCapabilities->write($this);
	        	}else{
		        	$this->putBool(false);
	        	}
	    	}
            $this->putBool($this->codeBuilderOverrideUri !== null);
	    	if($this->codeBuilderOverrideUri !== null){
		    	$this->putString($this->codeBuilderOverrideUri);
	    	}
		}
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_385){
            $this->putBool($this->hasQuiz);
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_465){
	        	$linkSettings = $this->linkSettings;
	        	if($linkSettings !== null){
		        	$this->putBool(true);
		        	$linkSettings->write($this);
	        	}else{
		        	$this->putBool(false);
	        	}
	    	}
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleEducationSettings($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
