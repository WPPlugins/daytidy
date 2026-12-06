<?php

namespace DayTidy\Application\Owner;

use DayTidy\Application\Configuration\Input;
use DayTidy\Application\Configuration\OfferingTaxonomies;
use DayTidy\Application\Configuration\OfferingDetails;
use DayTidy\Modules;
use DayTidyPro\Taxonomies\Offering\Presenter;
use DayTidyPro\Taxonomies\Offering\Sponsor;
use DayTidy\Application\ConfigurationProjection;
use DayTidy\Application\ServiceError;
use DayTidy\Booking\CheckoutReservation;
use DayTidy\Db;
use DayTidy\DisplayViews\Config;
use DayTidy\DisplayViews\Registry;
use DayTidy\Forms\Clients\Taxonomy as TaxonomyForm;
use DayTidy\Modules\Booking\Coupons\Manager;
use DayTidy\Posts\Coupon;
use DayTidy\Posts\View;
use DayTidy\Taxonomies\Offering\Category;
use DayTidy\Taxonomies\Offering\Host;
use DayTidy\Taxonomies\Offering\Label;
use DayTidy\Taxonomies\Offering\Location;
use Webilia\WP\Entities\Term;

final class SetupCatalog
{
    private const TERM_FIELDS = [
        Category::TAX => ['color'],
        Label::TAX => ['color', 'method'],
        Host::TAX => ['tel', 'email', 'featured_image'],
        Location::TAX => ['address', 'latitude', 'longitude', 'url', 'featured_image'],
        'daytidy-offering-presenter' => ['job', 'tel', 'email', 'url', 'featured_image'],
        'daytidy-offering-sponsor' => ['url', 'featured_image'],
    ];
    private const COUPON_FIELDS = ['code', 'enabled', 'discount', 'deduction', 'limit', 'period'];
    private const DISPLAY_FLAGS = ['show_image', 'show_title', 'show_datetime', 'show_excerpt', 'show_taxonomies',
        'show_offering_data', 'show_action'];

    /**
     * @return array<mixed>
     */
    public function coupon(int $id): array
    {
        $entity = (new Coupon())->entity($id);
        return ['id' => $id, 'code' => get_post_field('post_title', $id, 'raw'), 'enabled' => get_post_status($id) === 'publish',
            'discount' => (float) $entity->getDiscount(), 'deduction' => (float) $entity->getDeduction(),
            'limit' => (int) $entity->getLimit(), 'period' => (string) $entity->getPeriod(),
            'usage' => $entity->getUsage(), 'supported_fields' => self::COUPON_FIELDS];
    }

    /**
     * @param array<mixed> $values
     * @return array<mixed>
     */
    public function couponPlan(?int $id, array $values): array
    {
        Input::object($values, self::COUPON_FIELDS, 'values');
        $before = $id ? $this->coupon($id) : null;
        $after = $before ?? ['id' => null, 'enabled' => true, 'discount' => 0.0, 'deduction' => 0.0,
            'limit' => 0, 'period' => '', 'usage' => 0, 'supported_fields' => self::COUPON_FIELDS];
        $manager = new Manager();
        if (!$id || array_key_exists('code', $values))
        {
            $after['code'] = $manager->normalize(Input::name($values['code'] ?? null, 'code'));
            if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{0,63}$/D', $after['code'])) Input::invalid('code');
            $existing = $manager->post($after['code'], false);
            if (($existing && $existing->ID !== $id) || ($before && $before['usage'] > 0 && $after['code'] !== $before['code']))
                throw new ServiceError('configuration_conflict', 'code');
        }

        if (array_key_exists('enabled', $values)) $after['enabled'] = Input::boolean($values['enabled'], 'enabled');
        foreach (['discount' => 100, 'deduction' => 1000000000] as $name => $maximum)
        {
            if (!array_key_exists($name, $values)) continue;
            $value = $values[$name];
            if ((!is_int($value) && !is_float($value)) || !is_finite((float) $value) || $value < 0 || $value > $maximum) Input::invalid($name);
            $after[$name] = (float) $value;
        }

        if (array_key_exists('limit', $values)) $after['limit'] = Input::integer($values['limit'], 'limit', 0);
        if ($after['limit'] && $after['limit'] < $after['usage']) Input::invalid('limit');
        if (array_key_exists('period', $values))
        {
            $period = $values['period'];
            if (!is_string($period) || strlen($period) > 40 || ($period !== '' && !(new Coupon())->validPeriod($period)))
                Input::invalid('period');
            $after['period'] = $period;
        }

        if ($after['enabled'] && $after['discount'] <= 0 && $after['deduction'] <= 0) Input::invalid('discount');
        if ($before && $before !== $after && CheckoutReservation::hasActiveCouponHold(new Db(), $before['code']))
            throw new ServiceError('booking_conflict');
        return compact('id', 'before', 'after');
    }

    /**
     * @param array<mixed> $plan
     * @return array<mixed>
     */
    public function saveCoupon(array $plan, callable $trackPost): array
    {
        $data = $plan['after'];
        $post = new Coupon();
        $id = $this->savePost(Coupon::PT, $plan['id'], $data['code'], $data['enabled'] ? 'publish' : 'draft', $trackPost);
        $post->store($post->entity($id), ['discount' => $data['discount'], 'deduction' => $data['deduction'],
            'limit' => $data['limit'], 'period' => $data['period']]);
        $saved = $this->coupon($id);
        if (ConfigurationProjection::revision($saved) !== ConfigurationProjection::revision(array_replace($data, ['id' => $id]))) throw new ServiceError('configuration_conflict');
        return $saved;
    }

    /**
     * @return array<mixed>
     */
    public function view(int $id): array
    {
        return ['id' => $id, 'title' => get_post_field('post_title', $id, 'raw'), 'status' => get_post_status($id),
            'configuration' => Config::get($id)];
    }

    /**
     * @param array<mixed> $values
     * @return array<mixed>
     */
    public function viewPlan(?int $id, array $values): array
    {
        Input::object($values, ['title', 'type', 'style', 'session_mode', 'statuses', 'display', 'pagination'], 'values');
        $before = $id ? $this->view($id) : null;
        $after = $before ?? ['id' => null, 'status' => 'publish', 'configuration' => Config::normalize([])];
        if (!$id || array_key_exists('title', $values)) $after['title'] = Input::name($values['title'] ?? null, 'title');
        $config = $after['configuration'];
        if (isset($values['type'])) $config['type'] = Input::choice($values['type'], array_keys(Registry::types()), 'type');
        if (isset($values['style'])) $config['style'] = Input::choice($values['style'], array_keys(Registry::styles($config['type'])), 'style');
        if (isset($values['session_mode']))
            $config['sessions']['mode'] = Input::choice($values['session_mode'], array_keys(Registry::sessionModes()), 'session_mode');
        if (isset($values['statuses']))
        {
            $config['statuses'] = [];
            foreach (Input::list($values['statuses'], 'statuses', 10) as $status)
                $config['statuses'][] = Input::choice($status, array_keys(Registry::statuses()), 'statuses');
            if (!$config['statuses']) Input::invalid('statuses');
        }

        if (isset($values['display'])) $this->display($config['display'], $values['display']);
        if (isset($values['pagination']))
        {
            $pagination = Input::object($values['pagination'], ['method', 'per_page'], 'pagination');
            if (isset($pagination['method']))
                $config['pagination']['method'] = Input::choice($pagination['method'], array_keys(Registry::paginationMethods()), 'pagination.method');
            if (isset($pagination['per_page'])) $config['pagination']['per_page'] = Input::integer($pagination['per_page'], 'pagination.per_page', 1, 100);
        }

        $after['configuration'] = Config::normalize($config);
        return compact('id', 'before', 'after');
    }

    /**
     * @param array<mixed> $plan
     * @return array<mixed>
     */
    public function saveView(array $plan, callable $trackPost): array
    {
        $record = $plan['after'];
        $id = $this->savePost(View::PT, $plan['id'], $record['title'], $record['status'], $trackPost);
        $post = new View();
        $post->store($post->entity($id), ['view' => $record['configuration']]);
        $saved = $this->view($id);
        if (ConfigurationProjection::revision($saved) !== ConfigurationProjection::revision(array_replace($record, ['id' => $id]))) throw new ServiceError('configuration_conflict');
        return $saved;
    }

    /**
     * @return array<mixed>
     */
    public function term(string $taxonomy, int $id): array
    {
        $type = OfferingTaxonomies::requireTaxonomy($taxonomy, 'read');
        $term = OfferingTaxonomies::getTerm($id, $taxonomy);
        $editable = current_user_can($type->cap->edit_terms);
        $fields = $this->termFields($taxonomy, $id);
        if (!$editable && $taxonomy === 'daytidy-offering-presenter') unset($fields['tel'], $fields['email']);
        $media = [];
        foreach (['fallback_image', 'featured_image'] as $key)
            if (array_key_exists($key, $fields)) $media[$key] = $fields[$key] ? Input::siteReference((int) $fields[$key]) : null;
        return OfferingTaxonomies::term($term) + ['description' => $term->description, 'fields' => (object) $fields,
            'media' => (object) $media, 'editable' => $editable, 'retirement' => 'unsupported'];
    }

    /**
     * @param array<mixed> $values
     * @return array<mixed>
     */
    public function termPlan(string $taxonomy, int $id, array $values): array
    {
        if ($taxonomy === Category::TAX && array_key_exists('fallback_image', $values) && !$this->fallbackRegistered())
            throw new ServiceError('module_required', 'offering/fallback-image');
        $keys = $this->termKeys($taxonomy);
        Input::object($values, array_merge(['name', 'description'], $keys), 'values');
        $before = $after = $this->term($taxonomy, $id);
        if (!$before['editable']) throw new ServiceError('permission_denied');
        $fields = (array) $after['fields'];
        foreach ($values as $key => $value)
        {
            if ($key === 'name')
            {
                $values[$key] = Input::name($value, 'name');
                $canonical = OfferingTaxonomies::databaseText('name', $values[$key], $taxonomy, $id);
                if ($canonical === '' || strlen($canonical) > 200) Input::invalid('name');
                $after['name'] = OfferingTaxonomies::displayName($canonical);
            }
            else if ($key === 'description')
            {
                $values[$key] = $this->text($value, 'description', 2000);
                $after['description'] = OfferingTaxonomies::databaseText('description', $values[$key], $taxonomy, $id);
            }
            else $fields[$key] = $this->termValue($key, $value);
        }

        $after['fields'] = (object) $fields;
        $media = (array) $after['media'];
        foreach ($media as $key => $reference)
            $media[$key] = $fields[$key] ? Input::siteReference((int) $fields[$key]) : null;
        $after['media'] = (object) $media;
        return compact('taxonomy', 'id', 'before', 'after', 'values');
    }

    /**
     * @param array<mixed> $plan
     * @return array<mixed>
     */
    public function saveTerm(array $plan, callable $trackTerm): array
    {
        $taxonomy = $plan['taxonomy'];
        $id = $plan['id'];
        $trackTerm($id, $taxonomy);
        $term = array_intersect_key($plan['values'], array_flip(['name', 'description']));
        if ($term && is_wp_error(wp_update_term($id, $taxonomy, wp_slash($term)))) throw new ServiceError('configuration_conflict');
        $values = array_intersect_key((array) $plan['after']['fields'], $plan['values']);
        $this->saveTermFields($taxonomy, $id, $values);

        $saved = $this->term($taxonomy, $id);
        foreach ($plan['values'] as $key => $value)
        {
            $actual = array_key_exists($key, $saved) ? $saved[$key] : ((array) $saved['fields'])[$key] ?? null;
            $expected = array_key_exists($key, $plan['after']) ? $plan['after'][$key] : ((array) $plan['after']['fields'])[$key] ?? null;
            if ($actual !== $expected) throw new ServiceError('configuration_conflict', $key);
        }

        return $saved;
    }

    /** @param array<mixed> $values */
    public function saveTermFields(string $taxonomy, int $id, array $values): void
    {
        if ($values)
        {
            OfferingTaxonomies::requireTaxonomy($taxonomy, 'edit');
            $taxonomies = [Category::TAX => Category::class, Location::TAX => Location::class, Host::TAX => Host::class, Label::TAX => Label::class,
                'daytidy-offering-presenter' => Presenter::class, 'daytidy-offering-sponsor' => Sponsor::class];
            $type = new $taxonomies[$taxonomy]();
            $configured = [];
            $selected = [];
            foreach ($type->fields() as $field)
            {
                $name = $field->name();
                $key = substr($name, 8);
                if ($name === 'daytidy_' . $key && array_key_exists($key, $values))
                {
                    $configured[] = $field;
                    $selected[$name] = $values[$key] ?? '';
                }
            }

            (new TaxonomyForm())->fields($configured)->save(new Term($id), $selected);
        }

        $saved = $this->termFields($taxonomy, $id);
        foreach ($values as $key => $value)
            if (!array_key_exists($key, $saved) || $saved[$key] !== $value)
                throw new ServiceError('configuration_conflict', $key);
    }

    /**
     * @param mixed $input
     * @return array<mixed>
     */
    public function newTermFields(string $taxonomy, $input): array
    {
        $fields = Input::object($input, $this->termKeys($taxonomy), 'term.fields');
        foreach ($fields as $key => $value) $fields[$key] = $this->termValue($key, $value);
        return $fields;
    }

    /** @return array<mixed> */
    public function termFields(string $taxonomy, int $id): array
    {
        $fields = [];
        $entity = new Term($id);
        foreach ($this->termKeys($taxonomy) as $key)
        {
            $value = $entity->meta_get('daytidy_' . $key, '');
            $fields[$key] = $key === 'fallback_image' ? (is_scalar($value) ? (absint($value) ?: null) : null) : (is_scalar($value) ? (string) $value : '');
        }

        return $fields;
    }

    /** @return list<string> */
    public function termKeys(string $taxonomy): array
    {
        $keys = self::TERM_FIELDS[$taxonomy] ?? [];
        if ($taxonomy === Category::TAX && $this->fallbackRegistered()) $keys[] = 'fallback_image';
        return $keys;
    }

    private function fallbackRegistered(): bool
    {
        if (!Modules::enabled('offering/fallback-image')) return false;
        foreach ((new Category())->fields() as $field)
            if ($field->name() === 'daytidy_fallback_image') return true;
        return false;
    }

    /**
     * @param array<mixed> $config
     * @param mixed $values
     */
    private function display(array &$config, $values): void
    {
        $values = Input::object($values, ['common', 'list', 'grid', 'full_calendar'], 'display');
        foreach (Input::object($values['common'] ?? [], self::DISPLAY_FLAGS, 'display.common') as $key => $value)
            $config['common'][$key] = (int) Input::boolean($value, $key);
        foreach (Input::object($values['list'] ?? [], ['image_position', 'excerpt_length'], 'display.list') as $key => $value)
            $config['list'][$key] = $key === 'image_position' ? Input::choice($value, ['left', 'right', 'top'], $key) : Input::integer($value, $key, 0, 120);
        foreach (Input::object($values['grid'] ?? [], ['columns', 'excerpt_length'], 'display.grid') as $key => $value)
            $config['grid'][$key] = $key === 'columns' ? Input::integer($value, $key, 1, 6) : Input::integer($value, $key, 0, 120);
        $calendar = Input::object($values['full_calendar'] ?? [], ['default_view', 'show_session_time'], 'display.full_calendar');
        if (array_key_exists('default_view', $calendar))
            $config['full_calendar']['default_view'] = Input::choice($calendar['default_view'], $config['full_calendar']['enabled_views'], 'default_view');
        if (array_key_exists('show_session_time', $calendar))
            $config['full_calendar']['show_session_time'] = (int) Input::boolean($calendar['show_session_time'], 'show_session_time');
    }

    /**
     * @param mixed $value
     * @return int|string|null
     */
    private function termValue(string $key, $value)
    {
        if ($key === 'fallback_image' || $key === 'featured_image')
        {
            if ($value === null) return $key === 'fallback_image' ? null : '';
            $id = Input::referenceId($value, $key);
            if (!current_user_can('upload_files')) throw new ServiceError(ServiceError::FORBIDDEN);
            OfferingDetails::image($id);
            return $key === 'fallback_image' ? $id : (string) $id;
        }

        $text = $this->text($value, $key, 500);
        if ($key === 'method') return Input::choice($text, ['normal', 'featured', 'canceled'], $key);
        if ($text === '') return '';
        if ($key === 'color' && !sanitize_hex_color($text)) Input::invalid($key);
        if ($key === 'email' && !is_email($text)) Input::invalid($key);
        if ($key === 'url')
        {
            if (!wp_http_validate_url($text)) Input::invalid($key);
            return esc_url_raw($text, ['http', 'https']);
        }

        if (in_array($key, ['latitude', 'longitude'], true))
        {
            $max = $key === 'latitude' ? 90 : 180;
            if (!preg_match('/^-?\d+(?:\.\d+)?$/D', $text) || abs((float) $text) > $max) Input::invalid($key);
        }

        return $text;
    }

    /** @param mixed $value */
    private function text($value, string $key, int $limit): string
    {
        if (!is_string($value) || strlen($value) > $limit) Input::invalid($key);
        return sanitize_textarea_field($value);
    }

    private function savePost(string $type, ?int $id, string $title, string $status, callable $track): int
    {
        if ($id) $track($id);
        $post = ['post_type' => $type, 'post_title' => $title, 'post_status' => $status];
        if ($id) $post['ID'] = $id;
        $written = wp_insert_post(wp_slash($post), true);
        if (is_wp_error($written) || !$written) throw new ServiceError('configuration_conflict');
        $track($written);
        return $written;
    }
}
