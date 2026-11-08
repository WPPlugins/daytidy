<?php
namespace DayTidy\Modules\Booking\Core\ManualBooking;

class UploadedFiles
{
    /**
     * @param mixed[] $data
     * @return mixed[]
     */
    public function merge(array $data, string $request_key): array
    {
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- File names are sanitized with sanitize_file_name() after the upload error is verified.
        $files = isset($_FILES[$request_key]) && is_array($_FILES[$request_key]) ? $_FILES[$request_key] : [];
        $names = isset($files['name']) && is_array($files['name']) ? $files['name'] : [];
        $errors = isset($files['error']) && is_array($files['error']) ? $files['error'] : [];

        if (!count($names)) return $data;

        return $this->mergeTree($data, $names, $errors);
    }

    /**
     * @param mixed[] $data
     * @param mixed[] $names
     * @param mixed[] $errors
     * @return mixed[]
     */
    private function mergeTree(array $data, array $names, array $errors): array
    {
        foreach ($names as $key => $name)
        {
            $error = $errors[$key] ?? UPLOAD_ERR_NO_FILE;

            if (is_array($name))
            {
                $child = isset($data[$key]) && is_array($data[$key]) ? $data[$key] : [];
                $data[$key] = $this->mergeTree($child, $name, is_array($error) ? $error : []);
                continue;
            }

            $file_name = $this->fileName((string) $name, (int) $error);
            if ($file_name === '') continue;

            $data[$key] = $file_name;
        }

        return $data;
    }

    private function fileName(string $name, int $error): string
    {
        if ($error !== UPLOAD_ERR_OK || $name === '') return '';

        return sanitize_file_name(wp_basename($name));
    }
}
