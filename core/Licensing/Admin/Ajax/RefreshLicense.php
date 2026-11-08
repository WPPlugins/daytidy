<?php
namespace DayTidy\Licensing\Admin\Ajax;

use DayTidy\AjaxResult;
use DayTidy\Licensing\License;

class RefreshLicense extends ActivateLicense
{
    public function __construct()
    {
        parent::__construct('daytidy-refresh-license');
    }

    /**
     * @param mixed[] $data
     */
    public function perform(array $data): AjaxResult
    {
        return $this->ajaxResult(License::refresh(sanitize_key((string) ($data['product_id'] ?? ''))));
    }
}
