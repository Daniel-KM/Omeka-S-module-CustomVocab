<?php
namespace CustomVocab\Api\Representation;

use CustomVocab\Form\Element\CustomVocabSelect;
use Omeka\Api\Representation\AbstractEntityRepresentation;
use Omeka\Api\Representation\ItemSetRepresentation;
use Omeka\Api\Representation\UserRepresentation;

class CustomVocabRepresentation extends AbstractEntityRepresentation
{
    public function getControllerName()
    {
        return 'custom-vocab';
    }

    public function getJsonLdType()
    {
        return 'o:CustomVocab';
    }

    public function getJsonLd()
    {
        $itemSet = null;
        $owner = null;
        if ($this->itemSet()) {
            $itemSet = $this->itemSet()->getReference();
        }
        if ($this->owner()) {
            $owner = $this->owner()->getReference();
        }
        return [
            'o:label' => $this->label(),
            'o:lang' => $this->lang(),
            'o:terms' => $this->terms(),
            'o:uris' => $this->uris(),
            'o:item_set' => $itemSet,
            'o:owner' => $owner,
        ];
    }

    public function label(): string
    {
        return $this->resource->getLabel();
    }

    public function lang(): ?string
    {
        return $this->resource->getLang();
    }

    public function itemSet(): ?ItemSetRepresentation
    {
        return $this->getAdapter('item_sets')
            ->getRepresentation($this->resource->getItemSet());
    }

    public function terms()
    {
        return $this->resource->getTerms();
    }

    public function uris()
    {
        return $this->resource->getUris();
    }

    /**
     * Get the vocab type.
     *
     * The types are:
     *   - literal: a vocab containing terms
     *   - uri: a vocab containing URIs
     *   - resource: a vocab containing items in an item set
     */
    public function type(): ?string
    {
        // Normally, values are checked in adapter on save, so no more check.
        if ($this->resource->getItemSet()) {
            return 'resource';
        } elseif ($this->resource->getUris()) {
            return 'uri';
        } elseif ($this->resource->getTerms()) {
            return 'literal';
        } else {
            return null;
        }
    }

    /**
     * Get the vocab type's label.
     */
    public function typeLabel(): ?string
    {
        switch ($this->type()) {
            case 'literal':
                return 'Terms'; // @translate
            case 'uri':
                return 'URIs'; // @translate
            case 'resource':
                return 'Items'; // @translate
            default:
                return null;
        }
    }

    /**
     * List values as value/label, whatever the type.
     */
    public function listValues(array $options = []): array
    {
        switch ($this->type()) {
            case 'resource':
                return $this->listItemTitles($options) ?? [];
            case 'uri':
                return $this->listUriLabels($options) ?? [];
            case 'literal':
                return $this->listTerms() ?? [];
            default:
                return [];
        }
    }

    /**
     * List item titles by id when the vocab is based on an item set.
     */
    public function listItemTitles(array $options = []): ?array
    {
        $itemSet = $this->resource->getItemSet();
        if (!$itemSet) {
            return null;
        }
        // The titles are fetched in scalar queries instead of loading each item,
        // so the event "rep.resource.display_title" is skipped.
        $services = $this->getServiceLocator();
        $titles = $services->get('Omeka\ApiManager')
            ->search('items', ['item_set_id' => $itemSet->getId()], ['returnScalar' => 'title'])
            ->getContent();
        $lang = $this->lang();
        if ($lang && $titles) {
            $titles = $this->titlesInLanguage(array_keys($titles), $lang) + $titles;
        }
        $untitled = $this->getTranslator()->translate('[Untitled]');
        $result = [];
        foreach ($titles as $itemId => $title) {
            $result[$itemId] = (string) $title === '' ? $untitled : $title;
        }
        if (!empty($options['append_id_to_title'])) {
            $label = $this->getTranslator()->translate('%1$s (#%2$s)'); // @translate
            foreach ($result as $itemId => $title) {
                $result[$itemId] = sprintf($label, $title, $itemId);
            }
        }
        natcasesort($result);
        return $result;
    }

    /**
     * Get the first title of items in a language, like displayTitle().
     *
     * @return array Titles by item id, only for the items with such a title.
     */
    protected function titlesInLanguage(array $itemIds, string $lang): array
    {
        $services = $this->getServiceLocator();
        $titleId = (int) $services->get('Omeka\Connection')->fetchOne(
            'SELECT p.id FROM property p JOIN vocabulary v ON v.id = p.vocabulary_id WHERE v.prefix = "dcterms" AND p.local_name = "title"'
        );
        $isPublic = $services->get('Omeka\Acl')->userIsAllowed(\Omeka\Entity\Resource::class, 'view-all')
            ? ''
            : 'AND v.is_public = 1';
        $sql = <<<SQL
            SELECT v.resource_id, v.value
            FROM value v
            JOIN resource r ON r.id = v.resource_id
            LEFT JOIN resource_template rt ON rt.id = r.resource_template_id
            WHERE v.resource_id IN (:ids)
                AND v.property_id = COALESCE(rt.title_property_id, :title_id)
                AND v.lang = :lang
                AND v.value IS NOT NULL
                $isPublic
            ORDER BY v.id DESC
            SQL;
        // Ordered descending, so the first value of each item is kept.
        return $services->get('Omeka\Connection')->executeQuery(
            $sql,
            ['ids' => array_map('intval', $itemIds), 'title_id' => $titleId, 'lang' => $lang],
            ['ids' => \Doctrine\DBAL\Connection::PARAM_INT_ARRAY]
        )->fetchAllKeyValue();
    }

    /**
     * List of terms by term when the vocab is a simple list.
     */
    public function listTerms(): ?array
    {
        $terms = $this->resource->getTerms();
        return $terms
            ? array_combine($terms, $terms)
            : null;
    }

    /**
     * List of uris (as key) and labels when the vocab is a list of uris.
     */
    public function listUriLabels(array $options = []): ?array
    {
        $uris = $this->resource->getUris();
        if (!$uris) {
            return null;
        }
        $result = [];
        if (!empty($options['append_uri_to_label'])) {
            $sLabel = $this->getTranslator()->translate('%1$s <%2$s>'); // @translate
            foreach ($uris as $uri => $label) {
                $result[$uri] = strlen($label) ? sprintf($sLabel, $label, $uri) : $uri;
            }
        } else {
            foreach ($uris as $uri => $label) {
                $result[$uri] = strlen($label) ? $label : $uri;
            }
        }
        return $result;
    }

    public function owner(): ?UserRepresentation
    {
        return $this->getAdapter('users')
            ->getRepresentation($this->resource->getOwner());
    }

    /**
     * Get a select element for this custom vocab.
     */
    public function select(array $options = []): CustomVocabSelect
    {
        $options['custom_vocab_id'] = $this->id();
        return $this->getServiceLocator()->get('FormElementManager')
            ->get(CustomVocabSelect::class)
            ->setOptions($options);
    }
}
