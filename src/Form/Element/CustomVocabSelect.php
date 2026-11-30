<?php declare(strict_types=1);

namespace CustomVocab\Form\Element;

use Laminas\Form\Element\Select;
use Omeka\Api\Manager as ApiManager;

class CustomVocabSelect extends Select
{
    protected $attributes = [
        'type' => 'select',
        'multiple' => false,
        'class' => 'chosen-select',
    ];

    /**
     * @var ApiManager
     */
    protected $api;

    /**
     * @var array|null
     */
    protected $computedValueOptions;

    public function getInputSpecification(): array
    {
        $inputSpecification = parent::getInputSpecification();
        $inputSpecification['required'] = isset($this->attributes['required']) && $this->attributes['required'];
        return $inputSpecification;
    }

    public function setOptions(iterable $options)
    {
        $this->computedValueOptions = null;
        return parent::setOptions($options);
    }

    public function setOption(string $key, $value)
    {
        $this->computedValueOptions = null;
        return parent::setOption($key, $value);
    }

    public function getValueOptions(): array
    {
        // Avoid a recursive loop, since setValueOptions() may call this method.
        if ($this->computedValueOptions !== null) {
            return $this->computedValueOptions;
        }
        $this->computedValueOptions = [];

        $customVocabId = $this->getOption('custom_vocab_id');

        try {
            /** @var \CustomVocab\Api\Representation\CustomVocabRepresentation $customVocab */
            $customVocab = $this->api->read('custom_vocabs', $customVocabId)->getContent();
        } catch (\Omeka\Api\Exception\NotFoundException $e) {
            return [];
        }

        $valueOptions = $customVocab->listValues($this->getOptions());

        $prependValueOptions = $this->getOption('prepend_value_options');
        if (is_array($prependValueOptions)) {
            $valueOptions = $prependValueOptions + $valueOptions;
        }

        $this->setValueOptions($valueOptions);
        $this->computedValueOptions = $valueOptions;
        return $valueOptions;
    }

    public function setApiManager(ApiManager $api): self
    {
        $this->api = $api;
        return $this;
    }
}
