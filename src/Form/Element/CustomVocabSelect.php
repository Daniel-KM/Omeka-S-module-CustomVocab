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

    /**
     * Values of the vocabs by vocab and options, shared by all the elements.
     *
     * @var array
     */
    protected static $vocabValues = [];

    /**
     * Reset the values of the vocabs, for example after an update.
     */
    public static function resetCache(): void
    {
        self::$vocabValues = [];
    }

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

        // The same vocab may be used in several elements of a page, for example
        // in the templates of the resource form and of the value annotations.
        $options = $this->getOptions();
        unset($options['prepend_value_options']);
        $key = json_encode($options);
        $valueOptions = $key === false ? null : (self::$vocabValues[$key] ?? null);
        if ($valueOptions === null) {
            try {
                /** @var \CustomVocab\Api\Representation\CustomVocabRepresentation $customVocab */
                $customVocab = $this->api->read('custom_vocabs', $this->getOption('custom_vocab_id'))->getContent();
            } catch (\Omeka\Api\Exception\NotFoundException $e) {
                return [];
            }
            $valueOptions = $customVocab->listValues($options);
            if ($key !== false) {
                self::$vocabValues[$key] = $valueOptions;
            }
        }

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
