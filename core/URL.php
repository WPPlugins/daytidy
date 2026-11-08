<?php
namespace DayTidy;

use Webilia\WP\Helpers\Str;

class URL
{
    /**
     * Return Current Full URL
     *
     * @return string
     */
    public static function current(): string
    {
        $request_uri = isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI'])
            ? wp_unslash($_SERVER['REQUEST_URI'])
            : '/';

        // A current URL must stay on the configured WordPress site. Never use
        // HTTP_HOST, which is supplied by the request and can be forged.
        if (strpos($request_uri, '/') !== 0 || strpos($request_uri, '//') === 0) $request_uri = '/';

        $query = '';
        $query_position = strpos($request_uri, '?');
        if ($query_position !== false)
        {
            $query = substr($request_uri, $query_position);
            $request_uri = substr($request_uri, 0, $query_position);
        }

        $home_path = wp_parse_url(home_url('/', is_ssl() ? 'https' : 'http'), PHP_URL_PATH);
        $home_path = is_string($home_path) ? '/' . trim($home_path, '/') : '/';
        if ($home_path !== '/' && ($request_uri === $home_path || strpos($request_uri, $home_path . '/') === 0))
        {
            $request_uri = substr($request_uri, strlen($home_path));
            if ($request_uri === '') $request_uri = '/';
        }

        $request_uri .= $query;

        return esc_url_raw(home_url($request_uri, is_ssl() ? 'https' : 'http'));
    }

    /**
     * Remove a Query String from URL
     *
     * @param string $key
     * @param string $url
     * @return string
     */
    public static function remove(string $key, string $url = ''): string
    {
        // Default URL
        if (Str::trim($url) === '') $url = self::current();

        return remove_query_arg($key, $url);
    }

    /**
     * Add a Query String to URL
     *
     * @param string $key
     * @param string $value
     * @param string $url
     * @return string
     */
    public static function add(string $key, string $value, string $url = ''): string
    {
        // Default URL
        if (Str::trim($url) === '') $url = self::current();

        return add_query_arg($key, $value, $url);
    }

    /**
     * Add Multiple Key Values to URL
     *
     * @param mixed[] $vars
     * @param string $url
     * @return string
     */
    public static function multiple(array $vars, string $url = ''): string
    {
        // Default URL
        if (Str::trim($url) === '') $url = self::current();

        return add_query_arg($vars, $url);
    }
}
