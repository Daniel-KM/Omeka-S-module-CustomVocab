<?php declare(strict_types=1);

namespace CustomVocabTest;

use Laminas\ServiceManager\ServiceManager;
use Omeka\Mvc\Application;
use Omeka\Test\TestCase;

/**
 * Each test runs in a transaction that is rolled back.
 */
abstract class AbstractTestCase extends TestCase
{
    /**
     * @var \Laminas\Mvc\Application|null
     */
    protected static $application;

    public static function getApplication(): \Laminas\Mvc\Application
    {
        if (!self::$application) {
            $config = require OMEKA_PATH . '/application/config/application.config.php';
            $config['connection'] = (new \Laminas\Config\Reader\Ini())
                ->fromFile(OMEKA_PATH . '/application/test/config/database.ini');
            self::$application = Application::init($config);
        }
        return self::$application;
    }

    public static function resetApplication(): void
    {
        self::$application = null;
    }

    /**
     * Log in as admin, again after a clear of the entity manager.
     */
    public static function login(ServiceManager $services): void
    {
        $auth = $services->get('Omeka\AuthenticationService');
        $auth->clearIdentity();
        $auth->getAdapter()->setIdentity('admin@example.com')->setCredential('root');
        $auth->authenticate();
    }

    public function setUp(): void
    {
        $this->services()->get('Omeka\Connection')->beginTransaction();
        self::login($this->services());
    }

    public function tearDown(): void
    {
        \CustomVocab\Service\DataType\CustomVocabFactory::resetCache();
        $this->services()->get('Omeka\EntityManager')->clear();
        $this->services()->get('Omeka\Connection')->rollBack();
    }

    protected function services(): ServiceManager
    {
        return self::getApplication()->getServiceManager();
    }

    protected function api(): \Omeka\Api\Manager
    {
        return $this->services()->get('Omeka\ApiManager');
    }

    protected function propertyId(string $localName): int
    {
        return $this->services()->get('Omeka\EntityManager')
            ->getRepository(\Omeka\Entity\Property::class)
            ->findOneBy(['localName' => $localName])
            ->getId();
    }

    protected function literal(string $localName, string $value, ?string $lang = null): array
    {
        return [
            'type' => 'literal',
            'property_id' => $this->propertyId($localName),
            '@value' => $value,
            '@language' => $lang,
        ];
    }
}
