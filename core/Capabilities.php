<?php
namespace DayTidy;

use DayTidy\Posts\Offering;

class Capabilities
{
    const VERSION = '2026-06-22-2';
    const OPTION_KEY = 'daytidy_capabilities_version';

    const READ = 'read';
    const UPLOAD_FILES = 'upload_files';

    const ROLE_BOOKING_MANAGER = 'daytidy_booking_manager';
    const ROLE_STAFF_PROVIDER = 'daytidy_staff_provider';

    const ACCESS_ADMIN = 'daytidy_access_admin';
    const MANAGE_SETTINGS = 'daytidy_manage_settings';
    const MANAGE_OFFERINGS = 'daytidy_manage_offerings';
    const MANAGE_BOOKINGS = 'daytidy_manage_bookings';
    const MANAGE_RESOURCES = 'daytidy_manage_resources';
    const VIEW_REPORTS = 'daytidy_view_reports';
    const MANAGE_CUSTOMERS = 'daytidy_manage_customers';
    const ACCESS_FRONTEND_DASHBOARD = 'daytidy_access_frontend_dashboard';
    const MANAGE_OWN_SCHEDULE = 'daytidy_manage_own_schedule';
    const MANAGE_OWN_RESOURCES = 'daytidy_manage_own_resources';

    /**
     * @return array<string, string>
     */
    public static function all(): array
    {
        return [
            self::ACCESS_ADMIN => esc_html__('Access DayTidy admin', 'daytidy'),
            self::MANAGE_SETTINGS => esc_html__('Manage DayTidy settings', 'daytidy'),
            self::MANAGE_OFFERINGS => esc_html__('Manage offerings', 'daytidy'),
            self::MANAGE_BOOKINGS => esc_html__('Manage bookings', 'daytidy'),
            self::MANAGE_RESOURCES => esc_html__('Manage resources', 'daytidy'),
            self::VIEW_REPORTS => esc_html__('View reports', 'daytidy'),
            self::MANAGE_CUSTOMERS => esc_html__('Manage customers', 'daytidy'),
            self::ACCESS_FRONTEND_DASHBOARD => esc_html__('Access frontend dashboard', 'daytidy'),
            self::MANAGE_OWN_SCHEDULE => esc_html__('Manage own schedule', 'daytidy'),
            self::MANAGE_OWN_RESOURCES => esc_html__('Manage own resources', 'daytidy'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function roleLabels(): array
    {
        return [
            self::ROLE_BOOKING_MANAGER => esc_html__('DayTidy Booking Manager', 'daytidy'),
            self::ROLE_STAFF_PROVIDER => esc_html__('DayTidy Staff / Provider', 'daytidy'),
        ];
    }

    /**
     * @return array<string, string[]>
     */
    public static function roleCapabilities(): array
    {
        $capabilities = [
            'administrator' => array_keys(self::all()),
            self::ROLE_BOOKING_MANAGER => [
                self::READ,
                self::UPLOAD_FILES,
                self::ACCESS_ADMIN,
                self::MANAGE_OFFERINGS,
                self::MANAGE_BOOKINGS,
                self::MANAGE_RESOURCES,
                self::VIEW_REPORTS,
                self::MANAGE_CUSTOMERS,
                self::ACCESS_FRONTEND_DASHBOARD,
                self::MANAGE_OWN_SCHEDULE,
                self::MANAGE_OWN_RESOURCES,
            ],
            self::ROLE_STAFF_PROVIDER => [
                self::READ,
                self::UPLOAD_FILES,
                self::ACCESS_FRONTEND_DASHBOARD,
                self::MANAGE_OWN_SCHEDULE,
                self::MANAGE_OWN_RESOURCES,
            ],
        ];

        /** @var array<string, string[]> $capabilities */
        $capabilities = (array) apply_filters('DayTidy/F__DayTidy/Capabilities__roleCapabilities/capabilities', $capabilities);

        return $capabilities;
    }

    public static function maybeSync(): void
    {
        if (get_option(self::OPTION_KEY) === self::VERSION) return;

        self::sync();
    }

    public static function sync(): void
    {
        foreach (self::roleCapabilities() as $role => $capabilities)
        {
            $role_object = get_role($role);

            if (!$role_object && $role !== 'administrator')
            {
                add_role($role, self::roleLabels()[$role] ?? $role, array_fill_keys($capabilities, true));
                $role_object = get_role($role);
            }

            if (!$role_object) continue;

            foreach ($capabilities as $capability)
            {
                $role_object->add_cap($capability);
            }
        }

        update_option(self::OPTION_KEY, self::VERSION, false);
    }

    /**
     * @return array<string, string>
     */
    public static function postTypeCapabilities(string $capability): array
    {
        return [
            'edit_post' => $capability,
            'read_post' => $capability,
            'delete_post' => $capability,
            'edit_posts' => $capability,
            'edit_others_posts' => $capability,
            'delete_posts' => $capability,
            'publish_posts' => $capability,
            'read_private_posts' => $capability,
            'delete_private_posts' => $capability,
            'delete_published_posts' => $capability,
            'delete_others_posts' => $capability,
            'edit_private_posts' => $capability,
            'edit_published_posts' => $capability,
            'create_posts' => $capability,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function taxonomyCapabilities(string $capability): array
    {
        return [
            'manage_terms' => $capability,
            'edit_terms' => $capability,
            'delete_terms' => $capability,
            'assign_terms' => $capability,
        ];
    }

    public static function canAccessFrontendDashboard(): bool
    {
        if (!is_user_logged_in()) return false;

        foreach ([self::ACCESS_FRONTEND_DASHBOARD, self::MANAGE_OFFERINGS, self::MANAGE_BOOKINGS, self::MANAGE_RESOURCES] as $capability)
        {
            if (current_user_can($capability)) return true;
        }

        return false;
    }

    public static function canCreateOffering(): bool
    {
        return current_user_can(self::MANAGE_OFFERINGS) || current_user_can(self::MANAGE_OWN_SCHEDULE);
    }

    public static function canManageOffering(int $offering_id): bool
    {
        return self::userCanManageOffering(get_current_user_id(), $offering_id);
    }

    public static function userCanManageOffering(int $user_id, int $offering_id): bool
    {
        if ($user_id <= 0) return false;
        if ($offering_id <= 0)
            return user_can($user_id, self::MANAGE_OFFERINGS) || user_can($user_id, self::MANAGE_OWN_SCHEDULE);
        if (user_can($user_id, self::MANAGE_OFFERINGS)) return true;
        if (!user_can($user_id, self::MANAGE_OWN_SCHEDULE)) return false;

        $post = get_post($offering_id);
        if (!$post || $post->post_type !== Offering::PT) return false;

        return absint($post->post_author) === $user_id;
    }

    public static function canDeleteOffering(int $offering_id): bool
    {
        return self::canManageOffering($offering_id);
    }

    public static function canManageAllOfferings(): bool
    {
        return current_user_can(self::MANAGE_OFFERINGS);
    }

    public static function canManageAllResources(): bool
    {
        return current_user_can(self::MANAGE_RESOURCES);
    }

    public static function canManageOwnResources(): bool
    {
        return current_user_can(self::MANAGE_RESOURCES) || current_user_can(self::MANAGE_OWN_RESOURCES);
    }
}
