<?php
namespace DayTidy\Calendar;

class Module
{
    public function init(): void
    {
        (new FeedEndpoint())->init();
        (new AdminActions())->init();
        (new OfferingFeedMetabox())->init();
    }
}
