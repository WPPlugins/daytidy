<?php
namespace DayTidy\Widgets;

use DayTidy\Modules;
use DayTidy\Segments\Offering as Segment;
use Closure;

final class Definition
{
    public string $id;
    public string $label;
    public string $module;
    public string $segment;
    public bool $withOffering;
    /** @var array<string, array<string, mixed>> */
    public array $controls;
    /** @var array<string, mixed> */
    public array $supports;
    /** @var string[] */
    public array $targets;
    public string $legacyElement;
    public bool $legacyHeading;
    public bool $pro;
    private ?Closure $renderer;

    /** @param array<string, mixed> $settings */
    public function __construct(string $id, string $label, ?Closure $renderer = null, array $settings = [])
    {
        $this->id = $id;
        $this->label = $label;
        $this->renderer = $renderer;
        $this->module = $settings['module'] ?? 'offering/core';
        $this->segment = $settings['segment'] ?? '';
        $this->withOffering = $settings['withOffering'] ?? true;
        $this->controls = $settings['controls'] ?? [];
        $this->supports = $settings['supports'] ?? [
            'color' => ['text' => true, 'background' => true],
            'typography' => ['fontSize' => true, 'lineHeight' => true, '__experimentalFontFamily' => true],
            'spacing' => ['margin' => true, 'padding' => true],
            '__experimentalBorder' => ['color' => true, 'radius' => true, 'style' => true, 'width' => true],
            'align' => ['wide', 'full'],
            'anchor' => true,
            'html' => false,
        ];
        $this->targets = $settings['targets'] ?? ['root', 'content'];
        $this->legacyElement = $settings['legacyElement'] ?? '';
        $this->legacyHeading = $settings['legacyHeading'] ?? true;
        $this->pro = $settings['pro'] ?? false;
    }

    public function available(): bool
    {
        if ($this->renderer === null && $this->segment === '') return false;
        if ($this->module !== '' && !Modules::enabled($this->module)) return false;
        if ($this->withOffering && $this->module !== 'offering/core' && !Modules::enabled('offering/core')) return false;
        if ($this->segment !== '' && !class_exists($this->segment)) return false;
        if (!$this->pro) return true;

        foreach (Modules::get() as $module)
            if (($module->key ?? '') === $this->module) return true;

        return false;
    }

    public function blockName(): string
    {
        return 'daytidy/' . $this->id;
    }

    /** @return array<string, array<string, mixed>> */
    private function attributeControls(): array
    {
        $controls = $this->controls;
        if ($this->withOffering)
            $controls = ['offeringId' => ['type' => 'integer', 'default' => 0, 'label' => __('Offering', 'daytidy'), 'control' => 'offering']] + $controls;
        if (!empty($this->supports['anchor']))
            $controls['anchor'] = ['type' => 'string', 'default' => '', 'label' => __('HTML anchor', 'daytidy'), 'native' => true];

        return $controls;
    }

    /** @return array<string, mixed> */
    public function schema(): array
    {
        return [
            'id' => $this->id, 'blockName' => $this->blockName(), 'label' => $this->label,
            'context' => $this->withOffering ? 'offering' : 'application', 'module' => $this->module,
            'pro' => $this->pro,
            'available' => $this->available(), 'attributes' => (object) $this->attributeControls(),
            'supports' => (object) $this->supports, 'styleTargets' => $this->targets,
        ];
    }

    /** @return array<string, array<string, mixed>> */
    public function blockAttributes(): array
    {
        $attributes = [];
        foreach ($this->attributeControls() as $name => $field)
            $attributes[$name] = array_intersect_key($field, array_flip(['type', 'default', 'enum']));
        return $attributes;
    }

    /**
     * @param array<string, mixed> $attributes
     * @return array<string, mixed>
     */
    public function normalize(array $attributes): array
    {
        $values = [];
        foreach ($this->attributeControls() as $name => $field)
        {
            $value = $attributes[$name] ?? $field['default'];
            if (isset($field['enum']))
                $value = in_array($value, $field['enum'], true) ? $value : $field['default'];
            else if ($field['type'] === 'integer') $value = RenderContext::id($value);
            else if ($field['type'] === 'boolean') $value = is_bool($value) ? $value : $field['default'];
            else $value = is_string($value) ? sanitize_text_field($value) : $field['default'];
            $values[$name] = $value;
        }

        return $values;
    }

    /** @param array<string, mixed> $attributes */
    public function render(RenderContext $context, array $attributes = [], ?Segment $segment = null): string
    {
        if (!$this->available() || ($this->withOffering && !$context->offering)) return '';
        if ($this->renderer) return ($this->renderer)($context, $attributes);
        $segment = $segment ?? new $this->segment();
        if (!$segment instanceof Segment) return '';
        $attributes['id'] = $context->offering->id();
        $segment->withOffering($context->offering);
        return $segment->outputWithContext($attributes, $context);
    }
}
