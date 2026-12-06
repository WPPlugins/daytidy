<?php

namespace DayTidy\Application\Configuration;

use DayTidy\Application\ServiceError;
use DayTidy\Application\Owner\SetupCatalog;
use DayTidy\Db;
use DayTidy\Modules;
use DayTidy\Modules\Offering\Core\Handlers\TaxonomyPoolMetabox;
use DayTidy\Posts\Offering;
use WP_Taxonomy;
use WP_Term;

final class OfferingTaxonomies
{
    private const CATEGORY = 'daytidy-offering-category';
    private const TAXONOMIES = [
        self::CATEGORY => ['offering/category', 'daytidy_categories'],
        'daytidy-offering-tag' => ['offering/tag', null],
        'daytidy-offering-label' => ['offering/label', null],
        'daytidy-offering-host' => ['offering/host', 'daytidy_hosts'],
        'daytidy-offering-location' => ['offering/location', 'daytidy_locations'],
        'daytidy-offering-presenter' => ['offering/presenter', 'daytidy_presenters'],
        'daytidy-offering-sponsor' => ['offering/sponsor', 'daytidy_sponsors'],
    ];
    private const PRO = ['daytidy-offering-presenter', 'daytidy-offering-sponsor'];
    private const CORE = [self::CATEGORY, 'daytidy-offering-location', 'daytidy-offering-host'];
    private const LIMIT = 100;

    /**
     * These features are initialized by Offering Core, not standalone switches.
     * @return list<array{key: string, enabled: bool}>
     */
    public static function coreFeatures(): array
    {
        $features = [];
        foreach (self::CORE as $name)
            $features[] = ['key' => self::TAXONOMIES[$name][0], 'enabled' => self::registered($name) !== null];
        return $features;
    }

    /**
     * @return array<mixed>
     */
    public static function available(): array
    {
        $result = [];
        foreach (array_keys(self::TAXONOMIES) as $name)
        {
            $taxonomy = self::registered($name);
            if (!$taxonomy || !self::canRead($taxonomy)) continue;
            $result[] = [
                'taxonomy' => $name, 'label' => $taxonomy->labels->singular_name,
                'hierarchical' => $taxonomy->hierarchical, 'primary' => self::TAXONOMIES[$name][1] !== null,
                'multiple' => $name !== self::CATEGORY || Modules::enabled('offering/multiple_category'),
                'can_assign' => current_user_can($taxonomy->cap->assign_terms),
                'can_create' => current_user_can($taxonomy->cap->edit_terms),
                'supported_fields' => (new SetupCatalog())->termKeys($name),
            ];
        }

        return $result;
    }

    /**
     * @param mixed $name
     */
    public static function requireTaxonomy($name, string $action): WP_Taxonomy
    {
        $taxonomy = is_string($name) ? self::registered($name) : null;
        if (!$taxonomy)
        {
            $module = is_string($name) ? self::lifecycle($name) : null;
            if ($module) throw new ServiceError('module_required', $module);
            Input::invalid('taxonomy');
        }

        if ($action === 'create' && in_array($name, self::PRO, true))
            Input::invalid('taxonomy', ServiceError::FEATURE_UNAVAILABLE);
        $allowed = $action === 'read' ? self::canRead($taxonomy)
            : current_user_can(in_array($action, ['create', 'create_standalone', 'edit'], true) ? $taxonomy->cap->edit_terms : $taxonomy->cap->assign_terms);
        if (!$allowed) throw new ServiceError(ServiceError::FORBIDDEN);
        return $taxonomy;
    }

    private static function registered(string $name): ?WP_Taxonomy
    {
        $module = self::lifecycle($name);
        if (!$module || !Modules::enabled($module) || !is_object_in_taxonomy(Offering::PT, $name)) return null;
        return get_taxonomy($name) ?: null;
    }

    private static function lifecycle(string $name): ?string
    {
        // Core starts these features directly; their legacy standalone settings
        // do not describe the effective lifecycle. Other modules keep their gates.
        return in_array($name, self::CORE, true) ? 'offering/core' : (self::TAXONOMIES[$name][0] ?? null);
    }

    private static function canRead(WP_Taxonomy $taxonomy): bool
    {
        return current_user_can($taxonomy->cap->assign_terms) || current_user_can($taxonomy->cap->manage_terms)
            || current_user_can($taxonomy->cap->edit_terms);
    }

    /**
     * @return array<mixed>
     */
    public static function term(WP_Term $term): array
    {
        return Input::siteReference((int) $term->term_id) + [
            'name' => self::displayName($term->name), 'slug' => $term->slug,
            'parent' => $term->parent ? Input::siteReference((int) $term->parent) : null,
        ];
    }

    public static function databaseText(string $field, string $text, string $taxonomy, int $id = 0): string
    {
        return wp_unslash(sanitize_term_field($field, wp_slash($text), $id, $taxonomy, 'db'));
    }

    public static function displayName(string $name): string
    {
        return wp_specialchars_decode($name, ENT_QUOTES);
    }

    /**
     * Read and verify a term definition without writing.
     * @param mixed $value
     * @return array<mixed>
     */
    public static function definition($value, bool $standalone = false): array
    {
        $data = Input::object($value, ['taxonomy', 'name', 'slug', 'description', 'parent', 'fields'], 'term');
        $taxonomy = self::requireTaxonomy($data['taxonomy'] ?? null, $standalone ? 'create_standalone' : 'create');
        $catalog = new SetupCatalog();
        $fields = $catalog->newTermFields($taxonomy->name, $data['fields'] ?? []);
        $inputName = Input::name($data['name'] ?? null, 'term.name');
        $name = self::databaseText('name', $inputName, $taxonomy->name);
        if ($name === '' || strlen($name) > 200) Input::invalid('term.name');
        $slug = $data['slug'] ?? null;
        if (array_key_exists('slug', $data)
            && (!is_string($slug) || $slug === '' || strlen($slug) > 190 || sanitize_title($slug) !== $slug))
            Input::invalid('term.slug');
        $description = $data['description'] ?? null;
        $inputDescription = null;
        if (array_key_exists('description', $data))
        {
            if (!is_string($description) || strlen($description) > 2048) Input::invalid('term.description');
            $inputDescription = sanitize_textarea_field($description);
            $description = self::databaseText('description', $inputDescription, $taxonomy->name);
        }

        $parent = 0;
        $parentTerm = null;
        if (array_key_exists('parent', $data))
        {
            if (!$taxonomy->hierarchical) Input::invalid('term.parent');
            $parent = Input::referenceId($data['parent'], 'term.parent');
            $parentTerm = self::getTerm($parent, $taxonomy->name);
        }

        $terms = self::query(['taxonomy' => $taxonomy->name, 'name' => wp_slash($inputName), 'parent' => $parent,
            'hide_empty' => false, 'hierarchical' => false, 'number' => self::LIMIT + 1, 'cache_results' => false]);
        if (count($terms) > self::LIMIT) Input::invalid('term.name', 'configuration_too_large');
        $terms = array_values(array_filter($terms, static fn(WP_Term $term): bool => strtolower($term->name) === strtolower($name)));
        if (count($terms) > 1) Input::invalid('term.name', 'configuration_conflict');
        $existing = $terms[0] ?? null;
        if ($slug !== null)
        {
            $matches = self::query(['taxonomy' => $taxonomy->name, 'slug' => $slug, 'hide_empty' => false,
                'number' => 2, 'cache_results' => false]);
            if ($matches && (count($matches) !== 1 || !$existing || $matches[0]->term_id !== $existing->term_id))
                Input::invalid('term.slug', 'configuration_conflict');
        }

        if ($existing && ($existing->name !== $name || ($slug !== null && $existing->slug !== $slug)
            || ($description !== null && $existing->description !== $description)))
            Input::invalid('term.name', 'configuration_conflict');

        $normalizedSlug = $existing ? $existing->slug : ($slug ?? wp_unique_term_slug(sanitize_title($name), (object) [
            'taxonomy' => $taxonomy->name, 'parent' => $parent,
        ]));
        if ($normalizedSlug === '' || strlen($normalizedSlug) > 200) Input::invalid('term.slug');
        if ($existing)
            foreach ($fields as $key => $value)
                if (($catalog->termFields($taxonomy->name, (int) $existing->term_id)[$key] ?? null) !== $value)
                    Input::invalid("term.fields.$key", 'configuration_conflict');

        return ['taxonomy' => $taxonomy->name, 'name' => $name, 'slug' => $normalizedSlug, 'description' => $description,
            'parent' => $parent, 'parent_term' => $parentTerm ? self::term($parentTerm) : null,
            'existing' => $existing ? self::term($existing) : null, 'fields' => $fields, 'standalone' => $standalone,
            'input_name' => $inputName, 'input_description' => $inputDescription];
    }

    /**
     * @param array<mixed> $term
     */
    public static function saveTerm(array $term, Transaction $transaction, callable $trackTerm): int
    {
        $taxonomy = self::requireTaxonomy($term['taxonomy'], $term['standalone'] ? 'create_standalone' : 'create')->name;
        if ($term['parent'])
        {
            self::lockTerm($term['parent'], $taxonomy);
            if (self::term(self::getTerm($term['parent'], $taxonomy)) !== $term['parent_term'])
                throw new ServiceError('stale_revision');
        }

        if ($term['existing'])
        {
            $id = $term['existing']['id'];
            self::lockTerm($id, $taxonomy);
            $stored = self::getTerm($id, $taxonomy);
            if (self::term($stored) !== $term['existing']
                || ($term['description'] !== null && $stored->description !== $term['description']))
                throw new ServiceError('stale_revision');
            $fields = (new SetupCatalog())->termFields($taxonomy, $id);
            foreach ($term['fields'] ?? [] as $key => $value)
                if (($fields[$key] ?? null) !== $value) throw new ServiceError('stale_revision');
            return $id;
        }

        self::lockNewIdentity($term);
        $args = ['parent' => $term['parent'], 'slug' => $term['slug']];
        if ($term['input_description'] !== null) $args['description'] = wp_slash($term['input_description']);
        $created = null;
        $track = static function (int $id, int $taxonomyId, string $name) use ($taxonomy, $trackTerm, &$created): void
        {
            if ($name !== $taxonomy) return;
            $trackTerm($id, $taxonomy);
            if ($created === null) $created = $id;
        };
        add_action('create_term', $track, PHP_INT_MIN, 3);
        try { $result = wp_insert_term(wp_slash($term['input_name']), $taxonomy, $args); }
        finally { remove_action('create_term', $track, PHP_INT_MIN); }

        $transaction->assertBoundary();
        $transaction->check();
        if (is_wp_error($result))
        {
            if ($result->get_error_code() === 'term_exists') throw new ServiceError('stale_revision');
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        }

        $id = (int) $result['term_id'];
        $trackTerm($id, $taxonomy);
        if ($id !== $created) throw new ServiceError('stale_revision');
        $stored = self::getTerm($id, $taxonomy);
        if ($stored->name !== $term['name'] || (int) $stored->parent !== $term['parent']
            || ($term['slug'] !== null && $stored->slug !== $term['slug'])
            || ($term['description'] !== null && $stored->description !== $term['description']))
            throw new ServiceError('configuration_conflict', 'term');
        if (!empty($term['fields'])) (new SetupCatalog())->saveTermFields($taxonomy, $id, $term['fields']);
        return $id;
    }

    /**
     * @param mixed $assign
     * @param mixed $definitions
     * @return array<mixed>
     */
    public static function plan(int $id, $assign, $definitions): array
    {
        $terms = $identities = $slugs = [];
        foreach (Input::list($definitions, 'offering.term_definitions', 20) as $value)
        {
            $value = Input::object($value, ['alias', 'term'], 'offering.term_definitions');
            $alias = Input::alias($value['alias'] ?? null, 'term.alias');
            if (isset($terms[$alias])) Input::invalid('term.alias');
            $term = self::definition($value['term'] ?? null);
            $identity = $term['taxonomy'] . ':' . $term['parent'] . ':' . strtolower($term['name']);
            $slug = $term['taxonomy'] . ':' . $term['slug'];
            if (isset($identities[$identity]) || isset($slugs[$slug])) Input::invalid('term', 'configuration_conflict');
            $identities[$identity] = $slugs[$slug] = true;
            $terms[$alias] = $term;
        }

        $assignments = $before = $used = [];
        $count = 0;
        foreach (Input::list($assign, 'offering.taxonomies', count(self::TAXONOMIES)) as $value)
        {
            $path = 'offering.taxonomies';
            $value = Input::object($value, ['taxonomy', 'terms', 'primary'], $path);
            $name = self::requireTaxonomy($value['taxonomy'] ?? null, 'assign')->name;
            if (isset($assignments[$name])) Input::invalid($path);
            $old = $id ? self::state($id, $name) : ['ids' => [], 'primary' => 0, 'pool' => []];
            if ($old === null) Input::invalid($path, 'configuration_too_large');
            $before[$name] = $old;
            $selected = [];
            foreach (Input::list($value['terms'] ?? null, "$path.terms", self::LIMIT) as $ref)
            {
                $key = self::selection($ref, $name, $terms, $used);
                if (in_array($key, $selected, true)) Input::invalid("$path.terms");
                $selected[] = $key;
            }

            $count += count($selected);
            if ($count > self::LIMIT || ($name === self::CATEGORY && !Modules::enabled('offering/multiple_category') && count($selected) > 1))
                Input::invalid("$path.terms");
            $primary = null;
            if (array_key_exists('primary', $value))
            {
                $primary = self::selection($value['primary'], $name, $terms, $used);
                if (self::TAXONOMIES[$name][1] === null || !in_array($primary, $selected, true))
                    Input::invalid("$path.primary");
            }
            else if (self::TAXONOMIES[$name][1] !== null && $selected)
            {
                $primary = in_array($old['primary'], $selected, true) ? $old['primary'] : $selected[0];
            }

            $assignments[$name] = ['terms' => $selected, 'primary' => $primary];
        }

        if (count($used) !== count($terms)) Input::invalid('offering.term_definitions');
        return compact('terms', 'assignments', 'before');
    }

    /**
     * @param mixed $ref
     * @param array<mixed> $terms
     * @param array<mixed> $used
     * @return int|string
     */
    private static function selection($ref, string $taxonomy, array $terms, array &$used)
    {
        if (is_array($ref) && array_key_exists('alias', $ref))
        {
            Input::object($ref, ['alias'], 'term.reference');
            $alias = Input::alias($ref['alias'], 'term.reference');
            if (($terms[$alias]['taxonomy'] ?? null) !== $taxonomy) Input::invalid('term.reference');
            $used[$alias] = true;
            return $terms[$alias]['existing']['id'] ?? $alias;
        }

        $id = Input::referenceId($ref, 'term.reference');
        self::getTerm($id, $taxonomy);
        return $id;
    }

    /**
     * @param array<mixed> $plan
     * @return array<mixed>
     */
    public static function preview(array $plan): array
    {
        $before = $after = [];
        foreach ($plan['before'] as $name => $state)
            $before[] = ['taxonomy' => $name, 'terms' => $state['ids'], 'primary' => $state['primary'] ?: null];
        foreach ($plan['assignments'] as $name => $state) $after[] = ['taxonomy' => $name] + $state;
        $definitions = [];
        foreach ($plan['terms'] as $alias => $term)
            $definitions[] = ['alias' => $alias] + self::termPreview($term);
        return [$before, $after, $definitions];
    }

    /**
     * @param array<mixed> $term
     * @return array<mixed>
     */
    public static function termPreview(array $term): array
    {
        $preview = ['effect' => $term['existing'] ? 'reuse' : 'create',
            'taxonomy' => $term['taxonomy'], 'name' => self::displayName($term['name']), 'slug' => $term['existing']['slug'] ?? $term['slug'],
            'description' => $term['description'], 'parent' => $term['parent_term'], 'term' => $term['existing']];
        if ($term['fields']) $preview['fields'] = (object) $term['fields'];
        return $preview;
    }

    /**
     * @param array<mixed> $plan
     * @return array<mixed>
     */
    public static function save(CheckedOffering $offering, array $plan, Transaction $transaction, callable $trackTerm, WriteAccess $actor, bool $contentOnly = false): array
    {
        $aliases = $expected = [];
        foreach ($plan['terms'] as $alias => $term)
        {
            self::assertEditable($offering->id(), $actor, $contentOnly);
            $aliases[$alias] = ['id' => self::saveTerm($term, $transaction, $trackTerm), 'taxonomy' => $term['taxonomy']];
        }

        foreach ($plan['assignments'] as $name => $assignment)
        {
            self::requireTaxonomy($name, 'assign');
            $id = $offering->id();
            self::assertEditable($id, $actor, $contentOnly);
            $ids = array_map(static fn($ref): int => is_int($ref) ? $ref : $aliases[$ref]['id'], $assignment['terms']);
            if (count($ids) !== count(array_unique($ids))) Input::invalid('offering.taxonomies', 'configuration_conflict');
            $primary = $assignment['primary'];
            if (is_string($primary)) $primary = $aliases[$primary]['id'];
            $pool = [];
            $key = self::TAXONOMIES[$name][1];
            if ($key && $primary)
                foreach ($ids as $termId)
                {
                    $pool[$termId] = $plan['before'][$name]['pool'][$termId] ?? [];
                    $pool[$termId]['id'] = $termId;
                    $pool[$termId]['primary'] = (int) ($termId === $primary);
                }

            foreach (array_unique(array_merge($ids, $plan['before'][$name]['ids'])) as $termId)
            {
                self::lockTerm($termId, $name);
                $trackTerm($termId, $name);
            }

            if ($key)
                (new TaxonomyPoolMetabox($name, $key))->save($offering, [$name => $pool]);
            else
            {
                $result = wp_set_object_terms($id, $ids, $name);
                if (is_wp_error($result)) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
            }

            $transaction->assertBoundary();
            $transaction->check();
            sort($ids, SORT_NUMERIC);
            $expected[$name] = ['ids' => $ids, 'primary' => $primary ?? 0, 'pool' => $pool];
        }

        return ['aliases' => $aliases, 'expected' => $expected];
    }

    /**
     * @param array<mixed> $expected
     */
    public static function verify(int $id, array $expected): void
    {
        foreach ($expected as $taxonomy => $state)
        {
            wp_cache_delete($id, $taxonomy . '_relationships');
            self::requireTaxonomy($taxonomy, 'assign');
            if (self::state($id, $taxonomy) !== $state) throw new ServiceError('configuration_conflict');
        }
    }

    private static function assertEditable(int $id, WriteAccess $actor, bool $contentOnly): void
    {
        $actor->assertConfigurationRead();
        if (!$actor->offeringAllowed($id)) throw new ServiceError(ServiceError::FORBIDDEN);
        if (get_post_type($id) !== Offering::PT || !in_array(get_post_status($id), $contentOnly ? ['draft', 'publish'] : ['draft'], true))
            throw new ServiceError(ServiceError::INVALID_STATE);
    }

    /**
     * Read each bounded relationship set in two queries per page. These are private
     * stored-state dependencies, independently of display filters on term queries.
     *
     * @param list<int> $ids
     * @return array<int, array<string, array<mixed>|null>>
     */
    public static function states(array $ids): array
    {
        $result = [];
        $taxonomies = array_column(self::available(), 'taxonomy');
        if (!$ids || !$taxonomies) return $result;
        update_meta_cache('post', $ids);
        $db = new Db();
        foreach (array_chunk($ids, 100) as $page)
        {
            $objects = implode(',', array_fill(0, count($page), '%d'));
            $names = implode(',', array_fill(0, count($taxonomies), '%s'));
            $counts = $db->getResults($db->prepare(
                "SELECT tr.object_id, tt.taxonomy, COUNT(*) AS total
                 FROM #__term_relationships tr JOIN #__term_taxonomy tt ON tt.term_taxonomy_id=tr.term_taxonomy_id
                 WHERE tr.object_id IN ($objects) AND tt.taxonomy IN ($names)
                 GROUP BY tr.object_id, tt.taxonomy", array_merge($page, $taxonomies)
            ), ARRAY_A);
            self::checkQuery();
            $large = [];
            foreach ($counts as $row)
                if ((int) $row['total'] > self::LIMIT) $large[(int) $row['object_id']][$row['taxonomy']] = true;

            $eligible = [];
            foreach ($taxonomies as $taxonomy)
            {
                $allowed = [];
                foreach ($page as $id)
                {
                    if (isset($large[$id][$taxonomy])) $result[$id][$taxonomy] = null;
                    else
                    {
                        $state = self::poolState($id, $taxonomy);
                        if (count($state['pool']) > self::LIMIT)
                            $result[$id][$taxonomy] = null;
                        else
                        {
                            $result[$id][$taxonomy] = ['ids' => []] + $state;
                            $allowed[] = $id;
                        }
                    }
                }

                if ($allowed)
                {
                    $placeholders = implode(',', array_fill(0, count($allowed), '%d'));
                    $eligible[] = $db->prepare("(tt.taxonomy=%s AND tr.object_id IN ($placeholders))",
                        array_merge([$taxonomy], $allowed));
                }
            }

            if (!$eligible) continue;

            $where = implode(' OR ', $eligible);
            $maximum = count($page) * count($taxonomies) * (self::LIMIT + 1);
            $rows = $db->getResults(
                "SELECT tr.object_id, tt.taxonomy, tt.term_id
                 FROM #__term_relationships tr JOIN #__term_taxonomy tt ON tt.term_taxonomy_id=tr.term_taxonomy_id
                 WHERE $where ORDER BY tr.object_id, tt.taxonomy, tt.term_id LIMIT $maximum", ARRAY_A
            );
            self::checkQuery();
            if (count($rows) >= $maximum) throw new ServiceError('configuration_too_large');
            foreach ($rows as $row)
            {
                $id = (int) $row['object_id'];
                $taxonomy = $row['taxonomy'];
                if ($result[$id][$taxonomy] === null) continue;
                $result[$id][$taxonomy]['ids'][] = (int) $row['term_id'];
                if (count($result[$id][$taxonomy]['ids']) > self::LIMIT) $result[$id][$taxonomy] = null;
            }
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    private static function poolState(int $id, string $taxonomy): array
    {
        $key = self::TAXONOMIES[$taxonomy][1];
        $pool = $key ? get_post_meta($id, $key, true) : [];
        $pool = is_array($pool) ? array_filter($pool, 'is_array') : [];
        unset($pool[0]);
        return ['primary' => $key ? (int) get_post_meta($id, 'daytidy_' . $taxonomy, true) : 0, 'pool' => $pool];
    }

    private static function checkQuery(): void
    {
        global $wpdb;
        if ($wpdb->last_error) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
    }

    /** @return array<string, mixed>|null Null denotes a relationship too large to replace. */
    public static function state(int $id, string $taxonomy): ?array
    {
        $ids = wp_get_object_terms($id, $taxonomy, ['fields' => 'ids', 'orderby' => 'term_id',
            'number' => self::LIMIT + 1, 'hierarchical' => false, 'cache_results' => false]);
        if (is_wp_error($ids)) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        if (count($ids) > self::LIMIT) return null;
        $key = self::TAXONOMIES[$taxonomy][1];
        $pool = $key ? get_post_meta($id, $key, true) : [];
        if (is_array($pool) && count($pool) > self::LIMIT + 1) return null;
        $pool = is_array($pool) ? array_filter($pool, 'is_array') : [];
        unset($pool[0]);
        return ['ids' => array_map('intval', $ids), 'primary' => $key ? (int) get_post_meta($id, 'daytidy_' . $taxonomy, true) : 0,
            'pool' => $pool];
    }

    /**
     * @param array<mixed> $term
     */
    private static function lockNewIdentity(array $term): void
    {
        global $wpdb;
        $slug = $wpdb->get_var($wpdb->prepare(
            "SELECT t.term_id FROM {$wpdb->terms} t JOIN {$wpdb->term_taxonomy} tt ON tt.term_id=t.term_id
             WHERE t.slug=%s AND tt.taxonomy=%s FOR UPDATE", $term['slug'], $term['taxonomy']
        ));
        if ($wpdb->last_error) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        if ($slug) throw new ServiceError('stale_revision');
        $names = $wpdb->get_col($wpdb->prepare(
            "SELECT t.name FROM {$wpdb->terms} t JOIN {$wpdb->term_taxonomy} tt ON tt.term_id=t.term_id
             WHERE t.name=%s AND tt.taxonomy=%s AND tt.parent=%d FOR UPDATE",
            $term['name'], $term['taxonomy'], $term['parent']
        ));
        self::checkQuery();
        foreach ($names as $name)
            if (strtolower($name) === strtolower($term['name'])) throw new ServiceError('stale_revision');
    }

    private static function lockTerm(int $id, string $taxonomy): void
    {
        global $wpdb;
        $term = $wpdb->get_var($wpdb->prepare(
            "SELECT t.term_id FROM {$wpdb->terms} t INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_id=t.term_id
             WHERE t.term_id=%d AND tt.taxonomy=%s FOR UPDATE", $id, $taxonomy
        ));
        if ($wpdb->last_error) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        if (!$term) throw new ServiceError('stale_revision');
        wp_cache_delete($id, 'terms');
    }

    public static function getTerm(int $id, string $taxonomy): WP_Term
    {
        $term = get_term($id, $taxonomy);
        if (!$term instanceof WP_Term) throw new ServiceError(ServiceError::NOT_FOUND);
        return $term;
    }

    /**
     * @param array<mixed> $args
     * @return list<WP_Term>
     */
    public static function query(array $args): array
    {
        $terms = get_terms($args);
        if (is_wp_error($terms)) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        return array_values(array_filter($terms, static fn($term): bool => $term instanceof WP_Term));
    }
}
