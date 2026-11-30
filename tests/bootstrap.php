<?php declare(strict_types=1);

/**
 * Install a fresh test database with the module, using the core test tools.
 */

use CustomVocabTest\AbstractTestCase;
use Omeka\Module\Manager as ModuleManager;
use Omeka\Test\DbTestCase;

require dirname(__DIR__, 3) . '/bootstrap.php';

error_reporting(E_ALL);

$loader = new \Composer\Autoload\ClassLoader();
$loader->addPsr4('CustomVocab\\', dirname(__DIR__) . '/src/');
$loader->addPsr4('CustomVocabTest\\', __DIR__ . '/CustomVocabTest/');
$loader->register();

DbTestCase::dropSchema();
DbTestCase::installSchema();

// The core test application does not load the modules.
$services = AbstractTestCase::getApplication()->getServiceManager();
AbstractTestCase::login($services);
$moduleManager = $services->get('Omeka\ModuleManager');
$module = $moduleManager->getModule('CustomVocab');
if ($module->getState() === ModuleManager::STATE_NOT_INSTALLED) {
    $moduleManager->install($module);
}
AbstractTestCase::resetApplication();
