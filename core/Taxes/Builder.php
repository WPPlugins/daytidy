<?php
namespace DayTidy\Taxes;

use DayTidy\Plugin\Profile;
use Webilia\WP\Traits\View;

class Builder
{
    use View;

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
        return $this->view()->render('partials.taxes.builder.builder', $args);
    }
}
