<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

namespace pocketmine;

if(defined('pocketmine\_VERSION_INFO_INCLUDED')){
	return;
}
const _VERSION_INFO_INCLUDED = true;

const NAME = "Axiom";
const WEBSITE = "axiommc.bond";
const BASE_VERSION = "1.2.2-3";
const IS_DEVELOPMENT_BUILD = false;
const BUILD_NUMBER = 24;

if(NAME !== "Axiom" || WEBSITE !== "axiommc.bond"){
	throw new \RuntimeException("Invalid Axiom version metadata.");
}
