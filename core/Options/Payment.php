<?php
namespace DayTidy\Options;

use DayTidy\Data\Gateways;
use DayTidy\Application\Configuration\WriteLock;
use Webilia\WP\Option;
use Webilia\WP\Interfaces\Option as OptionInterface;

class Payment extends Option implements OptionInterface
{
    public function merge($value): bool
    {
        return (new WriteLock())->run(fn(): bool => parent::merge($value));
    }

    public function key(): string
    {
        return 'daytidy_pf';
    }

    public function default()
    {
        $appreciation = '<h3 class="daytidy-fe-title--lg">Thank you for your booking!</h3>
            <p class="daytidy-fe-description--md">Your reservation has been successfully completed. We look forward to seeing you at the offering. A confirmation email with the details of your booking has been sent to your inbox.</p>
            <p class="daytidy-fe-description--md">If you have any questions or need further assistance, feel free to contact us.</p>';

        return [
            'method' => 'gateways',
            'gateways' => [
                Gateways::FREE => [
                    'status' => 1,
                    'appreciation' => $appreciation,
                ],
                Gateways::ONSITE => [
                    'status' => 1,
                    'appreciation' => $appreciation,
                ],
                Gateways::WIRE_TRANSFER => [
                    'status' => 1,
                    'appreciation' => $appreciation,
                ],
            ],
        ];
    }
}
