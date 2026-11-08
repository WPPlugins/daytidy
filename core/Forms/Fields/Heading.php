<?php
namespace DayTidy\Forms\Fields;

use DayTidy\Html;
use DayTidy\Interfaces\Field as FieldInterface;
use Webilia\WP\Helpers\Arr;
use Webilia\WP\Interfaces\Entity;

class Heading extends Separator implements FieldInterface
{
    public static function html(array $args, ?Entity $entity = null): string
    {
        // HTML Markup
        $args = Heading::markup($args);

        // Generate Separator
        return parent::html($args);
    }

    /**
     * Generate an HTML markup if does not exist
     *
     * @param mixed[] $args
     * @return mixed[]
     */
    public static function markup(array $args): array
    {
        // Heading Tag
        $tag = Arr::ternary($args, 'tag', 'h3');
        $class = Html::get_daytidy_class('title--lg');

        // Heading & Sub-heading Markup
        if (Arr::isset($args, 'sub-heading')) $args['html'] = '<div class="daytidy-subheading"><h4 class="'. $class .'">'.$args['subject'].'</h4><p class="daytidy-subtitle '.Html::get_daytidy_class('description--sm-relaxed').'">'.$args['sub-heading'].'</p></div>';
        // Heading Markup
        else if (in_array($tag, ['h1','h2','h3','h4','h5','h6']) and Arr::empty($args, 'html') and Arr::isset($args, 'subject')) $args['html'] = '<'.$tag.' class="'. $class .'">'.$args['subject'].'</'.$tag.'>';

        return $args;
    }
}
