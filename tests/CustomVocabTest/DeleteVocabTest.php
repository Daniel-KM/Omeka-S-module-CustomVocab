<?php declare(strict_types=1);

namespace CustomVocabTest;

/**
 * On deletion of a vocab, its values get the type matching their content.
 */
class DeleteVocabTest extends AbstractTestCase
{
    public function testValuesConvertedByContent(): void
    {
        $api = $this->api();
        $connection = $this->services()->get('Omeka\Connection');
        $titleId = $this->propertyId('title');

        $vocab = $api->create('custom_vocabs', ['o:label' => 'Uris', 'o:uris' => 'https://example.org/a = A'])->getContent();
        $type = 'customvocab:' . $vocab->id();
        $linked = $api->create('items', [])->getContent();
        $item = $api->create('items', ['dcterms:title' => [
            ['type' => $type, 'property_id' => $titleId, '@id' => 'https://example.org/a', 'o:label' => 'A'],
        ]])->getContent();
        $connection->executeStatement(
            'INSERT INTO `value` (resource_id, property_id, type, `value`, is_public) VALUES (?, ?, ?, ?, 1)',
            [$item->id(), $titleId, $type, 'A literal']
        );
        $connection->executeStatement(
            'INSERT INTO `value` (resource_id, property_id, type, value_resource_id, is_public) VALUES (?, ?, ?, ?, 1)',
            [$item->id(), $titleId, $type, $linked->id()]
        );
        $template = $api->create('resource_templates', [
            'o:label' => 'With vocab',
            'o:resource_template_property' => [
                ['o:property' => ['o:id' => $titleId], 'o:data_type' => [$type]],
            ],
        ])->getContent();

        $api->delete('custom_vocabs', $vocab->id());

        $types = $connection
            ->executeQuery('SELECT type FROM `value` WHERE resource_id = ? ORDER BY id', [$item->id()])
            ->fetchFirstColumn();
        $this->assertSame(['uri', 'literal', 'resource:item'], $types);
        $dataTypes = $connection
            ->executeQuery('SELECT data_type FROM resource_template_property WHERE resource_template_id = ?', [$template->id()])
            ->fetchFirstColumn();
        $this->assertNotContains($type, array_map('strval', $dataTypes));
    }
}
