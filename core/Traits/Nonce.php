<?php
namespace DayTidy\Traits;

use Webilia\WP\Traits\Nonce as BaseNonce;

trait Nonce
{
    use BaseNonce;

    public function nonce_check(): bool
    {
        $nonce = $_REQUEST[$this->nonce_name] ?? null;

        if (!is_string($nonce)) return false;

        return (bool) wp_verify_nonce(
            sanitize_text_field(wp_unslash($nonce)),
            $this->nonce_action
        );
    }
}
