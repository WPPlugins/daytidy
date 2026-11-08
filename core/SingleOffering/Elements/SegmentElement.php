<?php
namespace DayTidy\SingleOffering\Elements;

use DayTidy\Interfaces\Segment as SegmentInterface;
use DayTidy\SingleOffering\Context;

class SegmentElement extends AbstractElement
{
    private string $segment_class;
    private bool $heading;

    public function __construct(string $key, string $label, string $segment_class, string $module_key = '', bool $heading = true)
    {
        parent::__construct($key, $label, $module_key);

        $this->segment_class = $segment_class;
        $this->heading = $heading;
    }

    public function defaultTitleVisible(): bool
    {
        return $this->heading;
    }

    /**
     * @param mixed[] $settings
     */
    public function render(Context $context, array $settings = []): string
    {
        if (!$this->available() || !class_exists($this->segment_class)) return '';

        $segment = new $this->segment_class();
        if (!$segment instanceof SegmentInterface) return '';

        $content = $segment
            ->entity(['id' => $context->offeringId()])
            ->output(['id' => $context->offeringId()]);

        return $this->wrap($content, '', $settings);
    }
}
