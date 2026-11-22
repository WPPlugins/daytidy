<?php
namespace DayTidy;

use Closure;
use DayTidy\Application\ServiceError;
use stdClass;
use WP_Error;
use WP_User;

class Customer
{
    /**
     * @param mixed[] $args
     * @param (callable(Closure): void)|null $defer_notification
     * @param WP_User|null $created_user Newly created WordPress account for transaction rollback cache cleanup.
     * @return int
     */
    public static function register(array $args, ?callable $defer_notification = null, ?WP_User &$created_user = null): int
    {
        $created_user = null;
        $first_name = $args['first_name'] ?? '';
        $last_name = $args['last_name'] ?? '';

        $email = $args['email'] ?? '';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return 0;

        // Email Check
        $existing = email_exists($email);

        // User Already Exists
        if ($existing !== false) return $existing;

        // DB
        $db = new Db();

        // Registration in WP
        $wp_registration = isset($args['wp_registration']) && $args['wp_registration'];
        $daytidy_registration = !$wp_registration;

        // DayTidy Registration
        if ($daytidy_registration)
        {
            $existing = $db->getVar($db->prepare(
                "SELECT `id` FROM `#__daytidy_customers` WHERE `email` = %s",
                $email
            ));

            // User Already Exists
            if ($existing) return (int) $existing;

            $now = current_time('Y-m-d H:i:s');
            $db->insert('daytidy_customers', [
                'first_name' => $first_name,
                'last_name' => $last_name,
                'email' => $email,
                'created_at' => $now,
                'updated_at' => $now,
            ], [
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
            ]);
            $user_id = $db->insertId();

            // Ensure that DayTidy does not create users with an ID lower than 1
            // million to prevent any conflicts with existing WordPress users.
            if ($user_id < 1000000)
            {
                $new_id = $user_id + 1000000;
                $db->update('daytidy_customers', [
                    'id' => $new_id,
                ], [
                    'id' => $user_id,
                ], [
                    '%d',
                ], [
                    '%d',
                ]);

                $user_id = $new_id;
            }
        }
        // WordPress Registration
        else
        {
            $username = $email;
            if (isset($args['username']) && trim($args['username'])) $username = $args['username'];

            if (isset($args['password']) && trim($args['password']))
            {
                $password = $args['password'];
                $user_id = wp_create_user($username, $password, $email);
            }
            else $user_id = self::registerGeneratedUser($username, $email, $defer_notification);

            if (is_wp_error($user_id) || absint($user_id) <= 0) return 0;

            $user_id = absint($user_id);

            $user = new stdClass();
            $user->ID = $user_id;
            $user->first_name = $first_name;
            $user->last_name = $last_name;

            $updated = wp_update_user($user);
            if (is_wp_error($updated))
            {
                if (is_multisite())
                {
                    if (!function_exists('wpmu_delete_user')) require_once ABSPATH . 'wp-admin/includes/ms.php';
                    wpmu_delete_user($user_id);
                }
                else
                {
                    if (!function_exists('wp_delete_user')) require_once ABSPATH . 'wp-admin/includes/user.php';
                    wp_delete_user($user_id);
                }

                return 0;
            }

            update_user_meta($user_id, 'nickname', trim($first_name . ' ' . $last_name));

            // DayTidy customer accounts must never receive a privileged role.
            $wp_user = new WP_User($user_id);
            $wp_user->set_role('subscriber');
            $created_user = $wp_user;
        }

        return (int) $user_id;
    }

    /**
     * Run native registration outside the booking transaction. Only core setup
     * mail is deferred. The operation ledger owns the registration attempt.
     * @param array<string, mixed> $customer
     * @return int|WP_Error
     */
    public static function registerVerifiedGuest(string $username, array $customer)
    {
        $email = $customer['email'];
        if (!get_role('subscriber')) return new WP_Error('registration_unavailable');

        $role = static fn(): string => 'subscriber';
        $auth = static fn(): bool => false;
        $identity = static function (array $data, bool $update, ?int $id, array $input = []) use ($username, $email): array
        {
            if (!$update && ($input['user_login'] ?? $data['user_login'] ?? '') === $username
                && ($data['user_login'] !== $username || strcasecmp($data['user_email'], $email) !== 0))
                throw new ServiceError('registration_unavailable');
            return $data;
        };
        $profile = static function (array $meta, WP_User $user, bool $update) use ($username, $customer): array
        {
            if ($update || $user->user_login !== $username) return $meta;
            $meta['first_name'] = $customer['first_name'];
            $meta['last_name'] = $customer['last_name'];
            $meta['nickname'] = trim($meta['first_name'] . ' ' . $meta['last_name']) ?: $username;
            return $meta;
        };
        add_filter('pre_option_default_role', $role, PHP_INT_MAX);
        add_filter('wp_pre_insert_user_data', $identity, PHP_INT_MAX, 4);
        add_filter('insert_user_meta', $profile, PHP_INT_MAX, 3);
        add_filter('send_auth_cookies', $auth, PHP_INT_MAX);
        $current_user = get_current_user_id();
        try
        {
            return self::registerGeneratedUser($username, $email, static function (Closure $effect): void {});
        }
        finally
        {
            remove_filter('pre_option_default_role', $role, PHP_INT_MAX);
            remove_filter('wp_pre_insert_user_data', $identity, PHP_INT_MAX);
            remove_filter('insert_user_meta', $profile, PHP_INT_MAX);
            try { wp_set_current_user($current_user); }
            finally { remove_filter('send_auth_cookies', $auth, PHP_INT_MAX); }
        }
    }

    public static function verifiedGuestAccount(Db $db, string $email, bool $lock = false): ?stdClass
    {
        $users = $db->wpdb()->users;
        $network = is_multisite();
        $columns = $network ? 'ID, user_login, spam, deleted' : 'ID, user_login';
        $rows = $db->getResults($db->prepare("SELECT $columns FROM $users WHERE user_email = %s LIMIT 2" . ($lock ? ' FOR UPDATE' : ''), $email));
        if ($db->wpdb()->last_error) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        if (!$rows) return null;
        if (count($rows) !== 1) throw new ServiceError('registration_unavailable');
        $user = $rows[0];
        if ($network && ((int) $user->spam || (int) $user->deleted))
            throw new ServiceError('network_account_unavailable');

        // Portal ownership is scoped to the booking site and uses the network user ID.
        return $user;
    }

    public static function guestAccountLockKey(Db $db, string $email): string
    {
        // WordPress shares this user table across all sites in the network.
        $wpdb = $db->wpdb();
        return 'daytidy_user_' . substr(hash('sha256', $wpdb->__get('dbname') . ':' . $wpdb->users . ':' . strtolower($email)), 0, 48);
    }

    public static function lockGuestAccount(Db $db, string $key, int $timeout): bool
    {
        return (int) $db->getVar($db->prepare(
            'SELECT IF(IS_USED_LOCK(%s)=CONNECTION_ID(), 0, GET_LOCK(%s, %d))', $key, $key, $timeout
        )) === 1;
    }

    /**
     * @param (callable(Closure): void)|null $defer_notification
     * @return int|\WP_Error
     */
    private static function registerGeneratedUser(string $username, string $email, ?callable $defer_notification)
    {
        if ($defer_notification === null) return register_new_user($username, $email);

        // Keep WordPress registration and its validation hooks. Delay the core mail callback.
        $priority = has_action('register_new_user', 'wp_send_new_user_notifications');
        if ($priority === false) return register_new_user($username, $email);

        remove_action('register_new_user', 'wp_send_new_user_notifications', $priority);
        try
        {
            $user_id = register_new_user($username, $email);
        }
        finally
        {
            add_action('register_new_user', 'wp_send_new_user_notifications', $priority);
        }

        if (is_int($user_id) && $user_id > 0)
        {
            $defer_notification(static function () use ($user_id): void
            {
                wp_send_new_user_notifications($user_id);
            });
        }

        return $user_id;
    }

    /**
     * @param int $id
     * @return false|stdClass|WP_User|null
     */
    public static function get(int $id)
    {
        $user = self::wp($id);
        if (!$user) $user = self::daytidy($id);

        return $user;
    }

    /**
     * @param int $id
     * @return stdClass|null
     */
    private static function daytidy(int $id): ?stdClass
    {
        // DB
        $db = new Db();

        $data = $db->getRow($db->prepare(
            "SELECT * FROM `#__daytidy_customers` WHERE `id` = %d",
            $id
        ));
        if (!$data) return null;

        $user = new stdClass();
        $user->ID = $data->id;
        $user->first_name = stripslashes($data->first_name);
        $user->last_name = stripslashes($data->last_name);
        $user->display_name = trim(stripslashes($data->first_name) . ' ' . stripslashes($data->last_name));
        $user->email = $data->email;
        $user->user_email = $data->email;
        $user->user_registered = $data->created_at;
        $user->data = $user;

        return $user;
    }

    /**
     * @param int $id
     * @return false|WP_User
     */
    private static function wp(int $id)
    {
        return get_userdata($id);
    }

    /**
     * @param int $id
     * @return false|stdClass|WP_User|null
     */
    public function booking(int $id)
    {
        // User ID
        $daytidy_customer_id = get_post_meta($id, 'daytidy_customer_id', true);
        if (get_post_meta($id, 'daytidy_public_guest', true))
        {
            $user_id = (int) $daytidy_customer_id;
            if ($user_id > 0 && (int) get_post_field('post_author', $id) === $user_id)
            {
                $user = self::wp($user_id);
                if ($user) return $user;
            }

            return $this->bookingMetaCustomer($id, 0);
        }

        // DayTidy Customer
        if (trim((string) $daytidy_customer_id) && is_numeric($daytidy_customer_id) && (int) $daytidy_customer_id >= 1000000)
        {
            $customer = $this->daytidy((int) $daytidy_customer_id);
            if ($customer) return $customer;

            return $this->bookingMetaCustomer($id, (int) $daytidy_customer_id);
        }

        // Booking
        $booking = get_post($id);

        // WordPress User
        return isset($booking->post_author) ? $this->wp((int) $booking->post_author) : null;
    }

    private function bookingMetaCustomer(int $booking_id, int $customer_id): stdClass
    {
        $first_name = (string) get_post_meta($booking_id, 'daytidy_first_name', true);
        $last_name = (string) get_post_meta($booking_id, 'daytidy_last_name', true);
        $email = (string) get_post_meta($booking_id, 'daytidy_email', true);

        $user = new stdClass();
        $user->ID = $customer_id;
        $user->first_name = $first_name;
        $user->last_name = $last_name;
        $user->display_name = trim($first_name . ' ' . $last_name);
        $user->email = $email;
        $user->user_email = $email;
        $user->data = $user;

        return $user;
    }
}
