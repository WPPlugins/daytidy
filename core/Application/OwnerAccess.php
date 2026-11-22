<?php

namespace DayTidy\Application;

/** Server-verified authority to view the site’s booking schedule and reports. */
interface OwnerAccess
{
    public function blogId(): int;

    public function assertScheduleRead(): void;

    public function assertReportRead(): void;

    /** @return int[]|null Explicitly authorized offering IDs, or null for an explicit unrestricted dimension. */
    public function offeringIds(): ?array;

    /** @return int[]|null Explicitly authorized resource IDs, or null for an explicit unrestricted dimension. */
    public function resourceIds(): ?array;
}
