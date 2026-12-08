<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

require_once __DIR__ . '/vendor/autoload.php';

$start = microtime(true);
$baseDir = __DIR__;
$outPhar = $baseDir . "/PocketMine-MP.phar";

// Verify internal Axiom structure, credits, and manifest before packaging.
\Axiom\Security\IntegrityGuard::verifyBoot();

if(file_exists($outPhar)){
    unlink($outPhar);
}

echo "Building $outPhar...\n";

$phar = new Phar($outPhar, 0, "PocketMine-MP.phar");
$phar->startBuffering();
$phar->setSignatureAlgorithm(Phar::SHA1);

echo "Adding src/...\n";
$phar->buildFromDirectory($baseDir, '/^' . preg_quote($baseDir . '/src', '/') . '/');

echo "Adding vendor/...\n";
$phar->buildFromDirectory($baseDir, '/^' . preg_quote($baseDir . '/vendor', '/') . '/');

$stub = '<?php define("pocketmine\\\\PATH", "phar://". __FILE__ ."/"); require_once("phar://". __FILE__ ."/src/pocketmine/PocketMine.php"); __HALT_COMPILER(); ?>';
$phar->setStub($stub);
$phar->setMetadata([
    "name" => "Axiom",
    "website" => "axiommc.bond",
    "version" => "1.3.0-4",
    "api" => "1.0.0",
    "minecraft" => "0.14.0 - 1.26.66.1+"
]);

$phar->stopBuffering();
copy($outPhar, $baseDir . "/Axiom.phar");

$elapsed = round(microtime(true) - $start, 3);
echo "Phar built successfully in {$elapsed}s! Total files: " . $phar->count() . "\n";
echo "File size: " . round(filesize($outPhar) / (1024 * 1024), 2) . " MB\n";
