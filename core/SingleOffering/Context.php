<?php
namespace DayTidy\SingleOffering;

use DayTidy\Config as DayTidyConfig;
use DayTidy\Entities\Offering as OfferingEntity;
use DayTidy\Render\Price;

class Context
{
    private static ?Context $current = null;

    private int $offering_id;
    private OfferingEntity $offering;
    /**
     * @var mixed[]
     */
    private array $config;
    private string $content;

    /**
     * @param mixed[] $config
     */
    public function __construct(int $offering_id, array $config, string $content)
    {
        $this->offering_id = $offering_id;
        $this->offering = new OfferingEntity($offering_id, DayTidyConfig::general());
        $this->config = $config;
        $this->content = $content;
    }

    public static function set(?Context $context): void
    {
        self::$current = $context;
    }

    public static function current(): ?Context
    {
        return self::$current;
    }

    public function offeringId(): int
    {
        return $this->offering_id;
    }

    public function offering(): OfferingEntity
    {
        return $this->offering;
    }

    /**
     * @return mixed[]
     */
    public function config(): array
    {
        return $this->config;
    }

    public function content(): string
    {
        return $this->content;
    }

    /**
     * @return array<int, array{title: string, price: string}>
     */
    public function pricingOptions(): array
    {
        $options = [];

        foreach ($this->offering->getOptions()->all() as $option)
        {
            $options[] = [
                'title' => $option->title(),
                'price' => (new Price($option->price()))->byOffering($this->offering)->render(),
            ];
        }

        return $options;
    }
}
