<?php
namespace CustomVocab\Service\DataType;

use CustomVocab\DataType\CustomVocab;
use Interop\Container\ContainerInterface;
use Laminas\ServiceManager\Factory\AbstractFactoryInterface;
use Omeka\Api\Exception\NotFoundException;

class CustomVocabFactory implements AbstractFactoryInterface
{
    /**
     * The vocabs are read in one query for all the data types.
     *
     * @var array|null Entities or false when not found, by id.
     */
    protected static $vocabs;

    /**
     * Reset the vocabs read, for example after an update in a long process.
     */
    public static function resetCache(): void
    {
        self::$vocabs = null;
        \CustomVocab\Form\Element\CustomVocabSelect::resetCache();
    }

    public function canCreate(ContainerInterface $services, $requestedName)
    {
        // The service manager can create a CustomVocab service if the name
        // matches the "customvocab:<id>" pattern and if the corresponding
        // custom vocabulary exists in the database.
        $isValidName = (bool) preg_match('/^customvocab:(\d+)$/', $requestedName, $matches);
        return $isValidName
            && $this->vocab($services, (int) $matches[1]) !== false;
    }

    public function __invoke(ContainerInterface $services, $requestedName, ?array $options = null)
    {
        // Derive the custom vocab ID, fetch the representation, and pass it to
        // the data type.
        $id = (int) substr($requestedName, strrpos($requestedName, ':') + 1);
        $vocab = $this->vocab($services, $id);
        if ($vocab === false) {
            throw new NotFoundException(sprintf('Custom vocab #%d not found.', $id));
        }
        return new CustomVocab($vocab);
    }

    /**
     * Get a custom vocab, all of them being loaded in one query.
     *
     * @return \CustomVocab\Api\Representation\CustomVocabRepresentation|false
     */
    protected function vocab(ContainerInterface $services, int $id)
    {
        $entityManager = $services->get('Omeka\EntityManager');
        // The entity manager may be cleared in a job, or a vocab may be deleted
        // or created after the first call, so the vocabs are read again.
        if (self::$vocabs === null
            || !array_key_exists($id, self::$vocabs)
            || (self::$vocabs[$id] && !$entityManager->contains(self::$vocabs[$id]))
        ) {
            self::$vocabs = [];
            foreach ($entityManager->getRepository(\CustomVocab\Entity\CustomVocab::class)->findAll() as $entity) {
                self::$vocabs[$entity->getId()] = $entity;
            }
            self::$vocabs[$id] ??= false;
        }
        return self::$vocabs[$id]
            ? $services->get('Omeka\ApiAdapterManager')->get('custom_vocabs')->getRepresentation(self::$vocabs[$id])
            : false;
    }
}
