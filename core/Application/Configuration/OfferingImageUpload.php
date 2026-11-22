<?php

namespace DayTidy\Application\Configuration;

use DayTidy\Application\ServiceError;
use DirectoryIterator;
use Throwable;

final class OfferingImageUpload
{
    public const ABILITY = 'upload-offering-image';
    private const MAX_BYTES = 1048576;
    private const MAX_SIDE = 4096;
    private const MIME_TYPES = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
    private const MARKER = '_daytidy_native_image_upload';

    /**
     * @param array<mixed> $input
     * @return array<mixed>
     */
    public static function input(array $input): array
    {
        $filename = $input['filename'] ?? null;
        $name = [];
        if (!is_string($filename) || strlen($filename) > 128
            || !preg_match('/^[a-zA-Z0-9_-][a-zA-Z0-9_ -]*\.(jpg|jpeg|png|webp)$/iD', $filename, $name))
            Input::invalid('filename');
        $filename = sanitize_file_name($filename);
        $mime = self::MIME_TYPES[strtolower($name[1])];
        $encoded = $input['data_base64'] ?? null;
        if (!is_string($encoded) || strlen($encoded) > 1398104) Input::invalid('data_base64');
        $bytes = base64_decode($encoded, true);
        if (!$bytes || strlen($bytes) > self::MAX_BYTES || base64_encode($bytes) !== $encoded)
            Input::invalid('data_base64');
        $image = @getimagesizefromstring($bytes);
        if (!$image || $image['mime'] !== $mime || $image[0] < 1 || $image[1] < 1
            || $image[0] > self::MAX_SIDE || $image[1] > self::MAX_SIDE)
            Input::invalid('data_base64');

        return ['filename' => $filename, 'mime' => $mime, 'bytes' => $bytes];
    }

    /**
     * @return array<mixed>
     */
    public static function storage(string $operation, ?string $token = null): array
    {
        $uploads = wp_get_upload_dir();
        $token = $token ?? bin2hex(random_bytes(12));
        if ($uploads['error'] || !preg_match('/^[a-f0-9]{64}$/D', $operation) || !preg_match('/^[a-f0-9]{24}$/D', $token))
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        $subdir = '/daytidy-owner-images/' . $operation . '-' . $token;
        return [
            'token' => $token,
            'upload_root' => hash('sha256', $uploads['basedir']),
            'temp_root' => hash('sha256', get_temp_dir()),
            'subdir' => $subdir,
        ];
    }

    /**
     * @param array<mixed> $image
     * @param array<mixed> $row
     */
    public static function save(
        array $image, array $row, Transaction $transaction, callable $trackPost, callable $authorize
    ): int
    {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';

        $authorize();
        $operation = $row['operation_id'];
        $storage = self::storage($operation, $row['upload_storage']['token']);
        $quota = is_multisite() && !get_site_option('upload_space_check_disabled') ? get_upload_space_available() : null;
        $size = strlen($image['bytes']);
        if ($size > wp_max_upload_size() || ($quota !== null && $size > $quota))
            Input::invalid('data_base64', 'upload_limit_exceeded');
        $temporary = self::temporary($operation, $storage['token']);
        $uploads = wp_get_upload_dir();
        $directory = $uploads['basedir'] . $storage['subdir'];
        if ($storage !== $row['upload_storage'] || file_exists($directory) || is_link($directory)
            || is_link(dirname($directory)))
            throw new ServiceError('outcome_unknown');
        $stream = @fopen($temporary, 'xb');
        if (!$stream) throw new ServiceError('outcome_unknown');
        $attachmentStarted = false;
        $id = 0;
        $upload = null;
        try
        {
            if (!chmod($temporary, 0600) || fwrite($stream, $image['bytes']) !== $size) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
            fclose($stream);
            $stream = null;

            $allowed = array_intersect(get_allowed_mime_types(), array_unique(self::MIME_TYPES));
            $type = wp_check_filetype_and_ext($temporary, $image['filename'], $allowed);
            if ($type['type'] !== $image['mime'] || !$type['ext'] || !empty($type['proper_filename']))
                Input::invalid('filename');
            // Decode once with the site's image editor before inserting a Media Library item.
            if (is_wp_error(wp_get_image_editor($temporary, ['mime_type' => $image['mime']])))
                Input::invalid('data_base64');

            $subdir = $storage['subdir'];
            $uploadDir = static function (array $dir) use ($subdir, $storage): array
            {
                if (hash('sha256', $dir['basedir']) !== $storage['upload_root'])
                    throw new ServiceError('outcome_unknown');
                return array_replace($dir, ['subdir' => $subdir, 'path' => $dir['basedir'] . $subdir,
                    'url' => $dir['baseurl'] . $subdir]);
            };
            add_filter('upload_dir', $uploadDir, PHP_INT_MAX);
            try
            {
                $file = ['name' => $image['filename'], 'tmp_name' => $temporary,
                    'size' => $size, 'type' => $image['mime'], 'error' => UPLOAD_ERR_OK];
                $upload = wp_handle_sideload($file, ['test_form' => false, 'mimes' => $allowed]);
            }
            finally { remove_filter('upload_dir', $uploadDir, PHP_INT_MAX); }

            $transaction->assertBoundary();
            $transaction->check();
            if (isset($upload['error']))
                throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
            if (($upload['type'] ?? '') !== $image['mime'] || !self::inDirectory($upload['file'], $directory)
                || !is_file($upload['file']) || hash_file('sha256', $upload['file']) !== hash('sha256', $image['bytes']))
                throw new ServiceError('outcome_unknown');

            $authorize();
            $attachmentStarted = true;
            $id = wp_insert_attachment([
                'post_title' => pathinfo($image['filename'], PATHINFO_FILENAME), 'post_mime_type' => $image['mime'],
                'post_author' => get_current_user_id(), 'post_status' => 'inherit', 'guid' => $upload['url'],
                'meta_input' => [self::MARKER => $operation],
            ], $upload['file'], 0, true);
            if (is_wp_error($id) || !$id) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
            $trackPost((int) $id);
            $transaction->assertBoundary();
            $transaction->check();
            $metadata = wp_generate_attachment_metadata($id, $upload['file']);
            $transaction->assertBoundary();
            if (!is_array($metadata) || empty($metadata['width']) || empty($metadata['height']))
                throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
            wp_update_attachment_metadata($id, $metadata);
            $transaction->assertBoundary();
            $transaction->check();
            if ($quota !== null && self::directorySize($directory) > $quota)
                Input::invalid('data_base64', 'upload_limit_exceeded');
            $authorize();
            $attachment = OfferingDetails::image($id);
            $attachedFile = get_attached_file($id, true);
            if (!OfferingDetails::offloaded($id) && (!$attachedFile || !is_file($attachedFile) || is_link($attachedFile)
                || realpath(dirname($attachedFile)) !== realpath($directory)
                || ($attachedFile !== $upload['file'] && ($metadata['original_image'] ?? '') !== basename($upload['file']))))
                throw new ServiceError('configuration_conflict');
            $storedMetadata = wp_get_attachment_metadata($id, true);
            if ((int) $attachment->post_author !== get_current_user_id() || $attachment->post_parent
                || $attachment->post_mime_type !== $image['mime'] || get_post_meta($id, self::MARKER, true) !== $operation
                || !is_array($storedMetadata)
                || array_intersect_key($storedMetadata, array_flip(['width', 'height', 'file']))
                    !== array_intersect_key($metadata, array_flip(['width', 'height', 'file'])))
                throw new ServiceError('configuration_conflict');
            return (int) $id;
        }
        catch (Throwable $error)
        {
            // A storage hook may already have moved the bytes outside the DB transaction.
            if ($attachmentStarted && ((!is_wp_error($id) && $id && OfferingDetails::offloaded($id))
                || ($upload && !is_file($upload['file']))))
                throw new ServiceError('outcome_unknown');
            throw $error;
        }
        finally
        {
            if (is_resource($stream)) fclose($stream);
            if (is_file($temporary) && !is_link($temporary)) @unlink($temporary);
        }
    }

    private static function inDirectory(string $file, string $directory): bool
    {
        return !is_link($directory) && realpath(dirname($file)) === realpath($directory);
    }

    private static function temporary(string $operation, string $token): string
    {
        return trailingslashit(get_temp_dir()) . 'daytidy-image-' . $operation . '-' . $token . '.tmp';
    }

    private static function directorySize(string $path): int
    {
        $size = 0;
        foreach (new DirectoryIterator($path) as $file)
            if (!$file->isDot() && $file->isFile() && !$file->isLink()) $size += $file->getSize();
        return $size;
    }

    /**
     * Clean only unreferenced files in the operation's exact directory.
     * @param array<mixed> $row
     */
    public static function cleanAbandoned(array $row): bool
    {
        try { return self::cleanFiles($row); }
        catch (Throwable $error) { return false; }
    }

    /**
     * @param array<mixed> $row
     */
    private static function cleanFiles(array $row): bool
    {
        $operation = $row['operation_id'];
        $token = $row['upload_storage']['token'] ?? null;
        if (!is_string($token)) return false;
        $storage = self::storage($operation, $token);
        if ($storage !== $row['upload_storage']) return false;

        $temporary = self::temporary($operation, $storage['token']);
        if (is_link($temporary) || (file_exists($temporary) && (!is_file($temporary) || !@unlink($temporary)))) return false;
        $uploads = wp_get_upload_dir();
        $directory = $uploads['basedir'] . $storage['subdir'];
        if (is_link($directory) || is_link(dirname($directory))) return false;
        global $wpdb;
        $prefix = ltrim($storage['subdir'], '/') . '/';
        $attachment = $wpdb->get_var($wpdb->prepare(
            "SELECT p.ID FROM {$wpdb->posts} p
             LEFT JOIN {$wpdb->postmeta} m ON p.ID=m.post_id AND m.meta_key IN (%s, '_wp_attached_file')
             WHERE p.post_type='attachment' AND (p.guid LIKE %s OR
             (m.meta_key=%s AND m.meta_value=%s) OR (m.meta_key='_wp_attached_file' AND m.meta_value LIKE %s)) LIMIT 1",
            self::MARKER, '%' . $wpdb->esc_like('/' . $prefix) . '%', self::MARKER, $operation,
            $wpdb->esc_like($prefix) . '%'
        ));
        if ($wpdb->last_error || $attachment) return false;
        if (!file_exists($directory)) return true;
        if (!is_dir($directory) || realpath(dirname($directory)) !== realpath($uploads['basedir']) . '/daytidy-owner-images')
            return false;
        foreach (new DirectoryIterator($directory) as $file)
        {
            if ($file->isDot()) continue;
            if (!$file->isFile() || $file->isLink() || !@unlink($file->getPathname())) return false;
        }

        return @rmdir($directory);
    }
}
