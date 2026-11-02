<?php
namespace CustomVocab\Service\DataType;

use CustomVocab\DataType\CustomVocab;
use Interop\Container\ContainerInterface;
use Laminas\ServiceManager\Factory\AbstractFactoryInterface;
use Omeka\Api\Exception\NotFoundException;

class CustomVocabFactory implements AbstractFactoryInterface
{
    /**
     * The data types are not shared, so the vocabs are read once by request.
     *
     * @var array Representations or false when not found, by id.
     */
    protected $vocabs = [];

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
     * @return \CustomVocab\Api\Representation\CustomVocabRepresentation|false
     */
    protected function vocab(ContainerInterface $services, int $id)
    {
        if (!array_key_exists($id, $this->vocabs)) {
            try {
                $this->vocabs[$id] = $services->get('Omeka\ApiManager')->read('custom_vocabs', $id)->getContent();
            } catch (NotFoundException $e) {
                $this->vocabs[$id] = false;
            }
        }
        return $this->vocabs[$id];
    }
}
