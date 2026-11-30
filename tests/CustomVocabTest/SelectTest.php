<?php declare(strict_types=1);

namespace CustomVocabTest;

class SelectTest extends AbstractTestCase
{
    public function testOptionsByElement(): void
    {
        $api = $this->api();
        $first = $api->create('custom_vocabs', ['o:label' => 'First', 'o:terms' => ['a', 'b']])->getContent();
        $second = $api->create('custom_vocabs', ['o:label' => 'Second', 'o:terms' => ['c']])->getContent();

        $select = $first->select();
        $this->assertSame(['a' => 'a', 'b' => 'b'], $select->getValueOptions());
        $this->assertSame(['c' => 'c'], $second->select()->getValueOptions());

        $select->setOption('custom_vocab_id', $second->id());
        $this->assertSame(['c' => 'c'], $select->getValueOptions());

        $select->setOptions(['custom_vocab_id' => $first->id(), 'prepend_value_options' => ['' => 'None']]);
        $this->assertSame(['' => 'None', 'a' => 'a', 'b' => 'b'], $select->getValueOptions());
    }

    public function testValuesSharedByElements(): void
    {
        $api = $this->api();
        $vocab = $api->create('custom_vocabs', ['o:label' => 'Shared', 'o:terms' => ['a']])->getContent();
        $this->assertSame(['a' => 'a'], $vocab->select()->getValueOptions());

        // The cache is used for a new element with the same options.
        $this->services()->get('Omeka\Connection')->executeStatement(
            'UPDATE custom_vocab SET terms = ? WHERE id = ?',
            [json_encode(['b']), $vocab->id()]
        );
        $this->assertSame(['a' => 'a'], $vocab->select()->getValueOptions());

        // An update via the api resets it.
        $api->update('custom_vocabs', $vocab->id(), ['o:label' => 'Shared', 'o:terms' => ['c']], [], ['isPartial' => true]);
        $this->assertSame(['c' => 'c'], $vocab->select()->getValueOptions());
    }

    public function testMissingVocab(): void
    {
        $select = $this->services()->get('FormElementManager')
            ->get(\CustomVocab\Form\Element\CustomVocabSelect::class, ['custom_vocab_id' => 999999]);
        $this->assertSame([], $select->getValueOptions());
    }
}
