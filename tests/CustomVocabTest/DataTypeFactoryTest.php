<?php declare(strict_types=1);

namespace CustomVocabTest;

use CustomVocab\Service\DataType\CustomVocabFactory;

class DataTypeFactoryTest extends AbstractTestCase
{
    public function tearDown(): void
    {
        CustomVocabFactory::resetCache();
        parent::tearDown();
    }

    public function testDataTypes(): void
    {
        $vocab = $this->api()->create('custom_vocabs', ['o:label' => 'Terms', 'o:terms' => ['a']])->getContent();
        $dataTypes = $this->services()->get('Omeka\DataTypeManager');
        $this->assertInstanceOf(\CustomVocab\DataType\CustomVocab::class, $dataTypes->get('customvocab:' . $vocab->id()));
        $this->assertFalse($dataTypes->has('customvocab:999999'));
    }

    public function testVocabReadAgainAfterClear(): void
    {
        $vocab = $this->api()->create('custom_vocabs', ['o:label' => 'Terms', 'o:terms' => ['a']])->getContent();
        $name = 'customvocab:' . $vocab->id();
        $dataTypes = $this->services()->get('Omeka\DataTypeManager');
        $dataTypes->build($name);

        $this->updateTerms($vocab->id(), ['a', 'b']);
        $this->services()->get('Omeka\EntityManager')->clear();
        $this->assertSame(['a' => 'a', 'b' => 'b'], $this->vocabOf($dataTypes->build($name))->listValues());
    }

    public function testResetCache(): void
    {
        $vocab = $this->api()->create('custom_vocabs', ['o:label' => 'Terms', 'o:terms' => ['a']])->getContent();
        $name = 'customvocab:' . $vocab->id();
        $dataTypes = $this->services()->get('Omeka\DataTypeManager');
        $dataTypes->build($name);

        $this->updateTerms($vocab->id(), ['c']);
        $this->services()->get('Omeka\EntityManager')->clear();
        CustomVocabFactory::resetCache();
        $this->assertSame(['c' => 'c'], $this->vocabOf($dataTypes->build($name))->listValues());
        self::login($this->services());
    }

    protected function updateTerms(int $id, array $terms): void
    {
        $this->services()->get('Omeka\Connection')->executeStatement(
            'UPDATE custom_vocab SET terms = ? WHERE id = ?',
            [json_encode($terms), $id]
        );
    }

    protected function vocabOf($dataType): \CustomVocab\Api\Representation\CustomVocabRepresentation
    {
        return (new \ReflectionProperty($dataType, 'vocab'))->getValue($dataType);
    }
}
