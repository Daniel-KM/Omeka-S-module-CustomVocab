<?php declare(strict_types=1);

namespace CustomVocabTest;

/**
 * The values of a vocab based on an item set are the titles of the items.
 */
class ItemTitlesTest extends AbstractTestCase
{
    protected int $itemSetId;

    protected array $items = [];

    public function setUp(): void
    {
        parent::setUp();
        $api = $this->api();
        $this->itemSetId = $api->create('item_sets', [])->getContent()->id();
        $inSet = ['o:item_set' => [['o:id' => $this->itemSetId]]];

        $template = $api->create('resource_templates', [
            'o:label' => 'With alternative title',
            'o:title_property' => ['o:id' => $this->propertyId('alternative')],
        ])->getContent();

        $this->items['multilingual'] = $api->create('items', $inSet + ['dcterms:title' => [
            $this->literal('title', 'Titre', 'fr'),
            $this->literal('title', 'Title', 'en'),
            $this->literal('title', 'Second title', 'en'),
        ]])->getContent();
        $this->items['french'] = $api->create('items', $inSet + ['dcterms:title' => [
            $this->literal('title', 'Seulement en français', 'fr'),
        ]])->getContent();
        $this->items['untitled'] = $api->create('items', $inSet)->getContent();
        $this->items['template'] = $api->create('items', $inSet + [
            'o:resource_template' => ['o:id' => $template->id()],
            'dcterms:alternative' => [
                $this->literal('alternative', 'Autre', 'fr'),
                $this->literal('alternative', 'Other', 'en'),
            ],
        ])->getContent();
    }

    public function testTitlesWithoutLanguage(): void
    {
        $vocab = $this->createVocab();
        $values = $vocab->listValues();
        $this->assertSame('Titre', $values[$this->items['multilingual']->id()]);
        $this->assertSame('[Untitled]', $values[$this->items['untitled']->id()]);
        $this->assertSame('Autre', $values[$this->items['template']->id()]);
    }

    public function testTitlesInLanguageOfVocab(): void
    {
        $values = $this->createVocab('en')->listValues();
        foreach ($this->items as $item) {
            $this->assertSame($item->displayTitle(null, 'en'), $values[$item->id()]);
        }
        $this->assertSame('Title', $values[$this->items['multilingual']->id()]);
        $this->assertSame('Seulement en français', $values[$this->items['french']->id()]);
        $this->assertSame('[Untitled]', $values[$this->items['untitled']->id()]);
        $this->assertSame('Other', $values[$this->items['template']->id()]);
    }

    public function testTitlesWithId(): void
    {
        $values = $this->createVocab()->listValues(['append_id_to_title' => true]);
        $id = $this->items['untitled']->id();
        $this->assertSame("[Untitled] (#$id)", $values[$id]);
    }

    protected function createVocab(?string $lang = null): \CustomVocab\Api\Representation\CustomVocabRepresentation
    {
        return $this->api()->create('custom_vocabs', [
            'o:label' => 'Items ' . ($lang ?? 'all'),
            'o:lang' => $lang,
            'o:item_set' => ['o:id' => $this->itemSetId],
        ])->getContent();
    }
}
