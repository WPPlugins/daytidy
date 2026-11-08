<?php
namespace DayTidy\Forms;

use DayTidy\Html;
use DayTidy\Plugin\Profile;
use Webilia\WP\Traits\View;

class Builder
{
    use View;

    /**
     * Constructor
     */
    public function __construct()
    {
        // Plugin Profile
        self::$profile = Profile::getInstance();
    }

    /**
     * @param mixed[] $args
     * @return string
     */
    public function display(array $args): string
    {
        return $this->view()->render('partials.forms.builder.builder', $args);
    }

    /**
     * @param mixed[] $args
     * @return string
     */
    public function build(array $args): string
    {
        if (!isset($args['context'])) return $this->view()->render('partials.forms.generator.build', $args);

        return Html::with_daytidy_context((string) $args['context'], function () use ($args): string {
            return $this->view()->render('partials.forms.generator.build', $args);
        });
    }
}
