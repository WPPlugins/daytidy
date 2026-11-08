<?php
namespace DayTidy\Licensing\Admin\Ajax;

use DayTidy\AjaxResult;
use DayTidy\Licensing\License;

class DeactivateLicense extends ActivateLicense
{
    public function __construct()
    {
        parent::__construct('daytidy-deactivate-license');
    }

    /**
     * @param mixed[] $data
     */
    public function perform(array $data): AjaxResult
    {
        return $this->ajaxResult(License::deactivate(sanitize_key((string) ($data['product_id'] ?? ''))));
    }
}
