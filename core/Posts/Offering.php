<?php
namespace DayTidy\Posts;

use DayTidy\Application\Configuration\Actor;
use DayTidy\Application\Configuration\EditorRevision;
use DayTidy\Application\Configuration\Schedule as ConfigurationSchedule;
use DayTidy\Application\Configuration\WriteAccess;
use DayTidy\Application\Configuration\WriteLock;
use DayTidy\Application\ServiceError;
use DayTidy\Assets;
use DayTidy\Capabilities;
use DayTidy\Config;
use DayTidy\Slug;
use Webilia\WP\Interfaces\Entity\Post;
use DayTidy\Modules\Offering\Core\Handlers\ScheduleMetabox as ScheduleMetaboxFormHandler;
use DayTidy\Modules\Offering\Core\Metaboxes\Details as DetailsMetabox;
use DayTidy\PostType;
use Webilia\WP\Interfaces\PostType as PostTypeInterface;
use DayTidy\Entities\Offering as OfferingEntity;
use WP_Post;

class Offering extends PostType implements PostTypeInterface
{
    const PT = 'daytidy-offering';
    const EP = 801;
    private static bool $configurationPostWrite = false;
    private ?int $preservedScheduleId = null;

    const NONCE = '_daytidy_nonce';

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct([
            'PT' => Offering::PT,
            'request_key' => 'daytidy',
            'nonce_name' => Offering::NONCE,
        ]);
    }

    /**
     * @return array<mixed>
     */
    public function args(): array
    {
        return apply_filters('DayTidy/F__DayTidy/Posts/Offering__args/args', [
            'labels' => $this->labels(
                esc_html__('Offering', 'daytidy'),
                esc_html__('Offerings', 'daytidy')
            ),
            'public' => true,
            'show_ui' => true,
            'show_in_menu' => false,
            'show_in_rest' => false,
            'supports' => [
                'title',
                'editor',
                'thumbnail',
                'author',
            ],
            'rewrite' => [
                'slug' => Slug::offerings(),
                'ep_mask' => Offering::EP,
            ],
            'menu_icon' => 'dashicons-text-page',
            'menu_position' => 31,
            'capabilities' => Capabilities::postTypeCapabilities(Capabilities::MANAGE_OFFERINGS),
            'map_meta_cap' => false,
        ]);
    }

    public function endpoints(): void
    {
        // Session Endpoint
        add_rewrite_endpoint(Slug::sessions(), Offering::EP);
    }

    public function init(): void
    {
        parent::init();

        // Details Metabox
        (new DetailsMetabox($this))->init();
        add_action('edit_form_top', [$this, 'editorRevisionField']);
        add_filter('wp_insert_post_data', [$this, 'guardEditorSave'], 10, 2);
        add_action('add_inline_data', [$this, 'quickEditRevision']);
        add_action('admin_enqueue_scripts', [$this, 'quickEditAssets']);
        add_action('wp_ajax_inline-save', [$this, 'guardQuickEditSave'], 0);
    }

    public function editorRevisionField(WP_Post $post): void
    {
        if ($post->post_type !== self::PT) return;
        printf('<input type="hidden" name="%s" value="%s">', esc_attr(EditorRevision::FIELD),
            esc_attr(EditorRevision::offering($post->ID, true)));
    }

    public function quickEditRevision(WP_Post $post): void
    {
        if ($post->post_type !== self::PT) return;
        try { $revision = EditorRevision::quickOffering($post); }
        catch (ServiceError $error) { return; }

        printf('<span data-daytidy-quick-edit-revision="%s"></span>', esc_attr($revision));
    }

    public function quickEditAssets(string $hook): void
    {
        if ($hook !== 'edit.php') return;
        $screen = get_current_screen();
        if (!$screen || $screen->post_type !== self::PT) return;
        wp_enqueue_script('daytidy-offering-quick-edit', Assets::url('dist/js/backend-offering-quick-edit.min.js'),
            ['inline-edit-post'], (new Assets())->version(), true);
    }

    public function guardQuickEditSave(): void
    {
        $id = (int) ($_POST['post_ID'] ?? 0);
        if ($id < 1 || get_post_type($id) !== self::PT || !current_user_can('edit_post', $id)) return;
        check_ajax_referer('inlineeditnonce', '_inline_edit');

        try
        {
            // Core reads and can update post data before wp_insert_post_data runs.
            (new WriteLock())->holdOfferingForRequest($id, static function () use ($id): void
            {
                wp_cache_delete($id, 'posts');
                wp_cache_delete($id, 'post_meta');
                $post = get_post($id);
                if (!$post || !EditorRevision::matches($_POST[EditorRevision::FIELD] ?? null, EditorRevision::quickOffering($post)))
                    throw new ServiceError('stale_revision');
            });
        }
        catch (ServiceError $error)
        {
            // Quick Edit uses the successful HTTP response body for inline errors.
            wp_die(esc_html__('The offering changed while you were editing. Reload the offerings list and review the current values before saving.', 'daytidy'),
                '', ['response' => 200]);
        }
    }

    /**
     * @param array<mixed> $data
     * @param array<mixed> $postarr
     * @return array<mixed>
     */
    public function guardEditorSave(array $data, array $postarr): array
    {
        $id = (int) ($postarr['ID'] ?? 0);
        $nonce = $_POST['_wpnonce'] ?? null;
        if (self::$configurationPostWrite || !$id || ($data['post_type'] ?? '') !== self::PT
            || ($_POST['action'] ?? '') !== 'editpost' || !is_string($nonce)
            || !wp_verify_nonce(wp_unslash($nonce), 'update-post_' . $id) || !current_user_can('edit_post', $id))
            return $data;

        try
        {
            (new WriteLock())->holdOfferingForRequest($id, static function () use ($id): void
            {
                $loader = $_GET['meta-box-loader-nonce'] ?? null;
                $blockMetabox = !empty($_GET['meta-box-loader']) && is_string($loader)
                    && wp_verify_nonce(wp_unslash($loader), 'meta-box-loader');
                $revision = $blockMetabox ? EditorRevision::blockOffering($id) : EditorRevision::offering($id, true);
                if (!EditorRevision::matches($_POST[EditorRevision::FIELD] ?? null, $revision))
                    throw new ServiceError('stale_revision');
                if (is_array($_POST['daytidy'] ?? null))
                {
                    $values = wp_unslash($_POST['daytidy']);
                    if (!ConfigurationSchedule::preservesLegacyEditorSchedule($id, $values))
                        ConfigurationSchedule::validateEditorCalendar($values);
                }
            });
        }
        catch (ServiceError $error)
        {
            if ($error->reason() === 'schedule_limit_exceeded')
                wp_die(esc_html__('The intraday schedule is too large. Shorten the range or reduce the number of occurrences.', 'daytidy'),
                    '', ['response' => 400, 'back_link' => true]);
            if (in_array($error->reason(), [ServiceError::INVALID_ARGUMENT, 'configuration_conflict', 'unsupported_mode'], true))
                wp_die(esc_html__('The calendar schedule contains invalid or ambiguous local times. Review its dates and timezone.', 'daytidy'),
                    '', ['response' => 400, 'back_link' => true]);
            wp_die(esc_html__('The offering changed while you were editing. Reload the editor and review the current values before saving.', 'daytidy'),
                '', ['response' => 409, 'back_link' => true]);
        }

        return $data;
    }

    public function save(int $post_id, $post): void
    {
        if (self::$configurationPostWrite || $post->post_type !== self::PT
            || !$this->nonce_check() || !current_user_can('edit_post', $post_id)
            || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)) return;
        (new WriteLock())->run(function () use ($post_id, $post): void
        {
            $preserved = $this->preservedScheduleId;
            try { parent::save($post_id, $post); }
            finally { $this->preservedScheduleId = $preserved; }
        });
    }

    public function writeConfigurationDraft(?int $id, ?string $title, ?WriteAccess $actor = null, ?string $content = null): int
    {
        $actor = $actor ?? Actor::current();
        $actor->assertConfigurationRead();
        if (!$actor->offeringAllowed($id ?? 0)) throw new ServiceError(ServiceError::FORBIDDEN);
        if ($id && (get_post_type($id) !== self::PT || get_post_status($id) !== 'draft'))
            throw new ServiceError(ServiceError::INVALID_STATE);
        $previous = self::$configurationPostWrite;
        self::$configurationPostWrite = true;
        try
        {
            $fields = $id ? ['ID' => $id] : [
                'post_type' => self::PT, 'post_status' => 'draft', 'post_author' => $actor->userId(),
            ];
            if ($title !== null) $fields['post_title'] = $title;
            if ($content !== null) $fields['post_content'] = $content;
            $result = $id ? wp_update_post(wp_slash($fields), true) : wp_insert_post(wp_slash($fields), true);
            if (is_wp_error($result) || !$result) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
            return (int) $result;
        }
        finally { self::$configurationPostWrite = $previous; }
    }

    /** Content-only application writer: never invokes schedule or option form saves. */
    public function writeConfigurationContent(int $id, ?string $title, ?string $content, WriteAccess $actor): void
    {
        $actor->assertConfigurationRead();
        if (!$actor->offeringAllowed($id) || !current_user_can('edit_post', $id))
            throw new ServiceError(ServiceError::FORBIDDEN);
        $status = get_post_status($id);
        if (get_post_type($id) !== self::PT || !in_array($status, ['draft', 'publish'], true))
            throw new ServiceError(ServiceError::INVALID_STATE);
        $previous = self::$configurationPostWrite;
        self::$configurationPostWrite = true;
        try
        {
            $fields = ['ID' => $id];
            if ($title !== null) $fields['post_title'] = $title;
            if ($content !== null) $fields['post_content'] = $content;
            $result = wp_update_post(wp_slash($fields), true);
            if (is_wp_error($result) || !$result || get_post_status($id) !== $status
                || ($title !== null && get_post_field('post_title', $id, 'raw') !== $title)
                || ($content !== null && get_post_field('post_content', $id, 'raw') !== $content))
                throw new ServiceError('configuration_conflict');
        }
        finally { self::$configurationPostWrite = $previous; }
    }

    /**
     * @param array<mixed> $data
     */
    public function store(Post $entity, array $data): void
    {
        $this->preservedScheduleId = ConfigurationSchedule::preservesLegacyEditorSchedule($entity->id(), $data)
            ? $entity->id() : null;
        if (!$this->preservesSchedule($entity->id())) (new ScheduleMetaboxFormHandler())->save($entity, $data);

        // Modules & Third Parties
        do_action('DayTidy/A__DayTidy/Posts/Offering__store/data', $entity, $data, $this);
    }

    public function preservesSchedule(int $id): bool
    {
        return $this->preservedScheduleId === $id;
    }

    public function entity(int $id): OfferingEntity
    {
        return new OfferingEntity($id, Config::general());
    }
}
