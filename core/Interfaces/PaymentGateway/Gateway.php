<?php

namespace DayTidy\Interfaces\PaymentGateway;

use DayTidy\Booking\Draft;
use DayTidy\Payment\Result;

interface Gateway
{
    /**
     * Initialize the Gateway
     *
     * @return void
     */
    public function init(): void;

    /**
     * Include Assets
     *
     * @return void
     */
    public function assets(): void;

    /**
     * Register Hooks
     *
     * @return void
     */
    public function hooks(): void;

    /**
     * Unique Key of Payment Gateway
     *
     * @return string
     */
    public function key(): string;

    /**
     * Gateway Configuration Options
     *
     * @return mixed[]
     */
    public function options(): array;

    /**
     * Gateway Name
     *
     * @return string
     */
    public function name(): string;

    /**
     * Gateway Default Name
     * @return string
     */
    public function title(): string;

    /**
     * Gateway Comment
     *
     * @return string
     */
    public function comment(): string;

    /**
     * Appreciation Message
     *
     * @return string
     */
    public function appreciation(): string;

    /**
     * Is Gateway Enabled?
     *
     * @return bool
     */
    public function enabled(): bool;

    /**
     * Is Gateway Disabled?
     *
     * @return bool
     */
    public function disabled(): bool;

    /**
     * Appreciation Page
     *
     * @param string[] $args
     * @return string
     */
    public function redirect(array $args = []): string;

    /**
     * Gateway Type
     *
     * @return string
     */
    public function type(): string;

    /**
     * Gateway Configuration Form
     *
     * @return string
     */
    public function config(): string;

    /**
     * Gateway Checkout Form
     *
     * @return string
     */
    public function checkout(): string;

    /**
     * Perform Post Payment Jobs
     *
     * @param mixed[] $params
     */
    public function perform(array $params): Result;

    /**
     * @param Draft $booking
     * @return self
     */
    public function setBooking(Draft $booking): self;

    /**
     * @return Draft|null
     */
    public function getBooking(): ?Draft;
}
