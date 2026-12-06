<?php
namespace DayTidy\Modules\Booking\Core;

use DayTidy\Application\ServiceError;
use DayTidy\Booking\DepositPayments;
use DayTidy\Booking\CheckoutReservation;
use DayTidy\Modules\Booking\CustomerPortal\AccessService;
use DayTidy\Modules\Booking\CustomerPortal\UrlService;
use DayTidy\Posts\Booking;

final class InstallmentActions
{
    const RETURN = 'daytidy_installment_return';
    const PAY = 'daytidy_installment_pay';
    const MANAGE = 'daytidy_installment_manage';

    public function init(): void
    {
        add_action('admin_post_' . self::RETURN, [$this, 'returned']);
        add_action('admin_post_nopriv_' . self::RETURN, [$this, 'returned']);
        add_action('admin_post_' . self::PAY, [$this, 'pay']);
        add_action('admin_post_nopriv_' . self::PAY, [$this, 'pay']);
        add_action('admin_post_' . self::MANAGE, [$this, 'manage']);
        add_action(DepositPayments::RECONCILE, [(new DepositPayments()), 'reconcile']);
        add_action('admin_footer', [$this, 'adminForm']);
        add_action('admin_notices', [$this, 'notice']);
    }

    public function returned(): void
    {
        nocache_headers();
        $id = absint($this->value($_GET, 'booking'));
        $key = $this->value($_GET, 'attempt');
        if (!$id || !preg_match('/^[a-f0-9]{32}$/D', $key) || !DepositPayments::terms($id))
            wp_die(esc_html__('Payment reference is invalid.', 'daytidy'), '', ['response' => 404]);

        try { $known = (new DepositPayments())->synchronize($id, $key); }
        catch (ServiceError $error)
        {
            wp_die(esc_html__('The payment result is being checked. Please check your booking again shortly.', 'daytidy'), '', ['response' => 503]);
        }

        if (!$known) wp_die(esc_html__('Payment reference is invalid.', 'daytidy'), '', ['response' => 404]);
        $url = (new UrlService())->bookingUrl($id);
        if ($url)
        {
            wp_safe_redirect($url);
            exit;
        }

        $summary = DepositPayments::amounts($id);
        $currency = $summary['currency'];
        $message = sprintf(
            /* translators: 1: collected amount, 2: outstanding amount, 3: currency code. */
            __('Payment received to date: %1$s %3$s. Outstanding balance: %2$s %3$s.', 'daytidy'),
            \DayTidy\Render\Price::value($summary['amount_paid'], $currency),
            \DayTidy\Render\Price::value($summary['outstanding_balance'], $currency),
            $currency
        );
        wp_die(esc_html($message), esc_html__('Booking payment', 'daytidy'), ['response' => 200]);
    }

    public function pay(): void
    {
        nocache_headers();
        $id = absint($this->value($_POST, 'booking'));
        $token = $this->value($_POST, 'token');
        if (!wp_verify_nonce($this->value($_POST, '_wpnonce'), self::PAY . $id)
            || !(new AccessService())->canManage($id, $token))
            wp_die(esc_html__('Verify your booking access before paying.', 'daytidy'), '', ['response' => 403]);

        try
        {
            $url = (new DepositPayments())->open($id, CheckoutReservation::hasCheckoutHold($id));
            // The registered payment gateway supplies the checkout URL.
            wp_redirect($url, 303);
            exit;
        }
        catch (ServiceError $error)
        {
            wp_die(esc_html__('The balance payment could not be prepared. Return to your booking to try again.', 'daytidy'), '', ['response' => 409, 'back_link' => true]);
        }
    }

    public function manage(): void
    {
        $id = absint($this->value($_POST, 'booking'));
        $request = $this->value($_POST, 'request');
        if (!$this->canEdit($id) || !wp_verify_nonce($this->value($_POST, '_wpnonce'), self::MANAGE . $id)
            || !preg_match('/^[a-f0-9]{32}$/D', $request))
            wp_die(esc_html__('You cannot manage this booking payment.', 'daytidy'), '', ['response' => 403]);

        $payments = new DepositPayments();
        $status = 'submitted';
        try
        {
            $operation = $this->value($_POST, 'operation');
            if ($operation === 'offline')
                $payments->offline($id, $this->value($_POST, 'offline_amount'), $request);
            else if ($operation === 'refund')
                $payments->refund($id, absint($this->value($_POST, 'payment_id')), $this->value($_POST, 'refund_amount'), $request);
            else if ($operation === 'review_attempt')
                $payments->reviewAttempt($id);
            else throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        }
        catch (ServiceError $error) { $status = 'failed'; }

        wp_safe_redirect(add_query_arg('daytidy_payment_result', $status, get_edit_post_link($id, 'raw')), 303);
        exit;
    }

    public function adminForm(): void
    {
        $screen = get_current_screen();
        if (!$screen || $screen->base !== 'post' || $screen->post_type !== Booking::PT) return;
        $id = get_the_ID();
        if (!$id || !$this->canEdit($id) || !DepositPayments::terms($id)) return;
        echo '<form id="daytidy-installment-management" method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="' . esc_attr(self::MANAGE) . '">';
        echo '<input type="hidden" name="booking" value="' . esc_attr((string) $id) . '">';
        echo '<input type="hidden" name="request" value="' . esc_attr(bin2hex(random_bytes(16))) . '">';
        wp_nonce_field(self::MANAGE . $id);
        echo '</form>';
    }

    public function notice(): void
    {
        $screen = get_current_screen();
        if (!$screen || $screen->base !== 'post' || $screen->post_type !== Booking::PT) return;
        $result = $this->value($_GET, 'daytidy_payment_result');
        if (!in_array($result, ['submitted', 'failed'], true)) return;

        echo \Webilia\UI\Notice::render([
            'tone' => $result === 'submitted' ? 'info' : 'danger',
            'message' => $result === 'submitted'
                ? __('Payment request processed. The ledger shows amounts confirmed so far.', 'daytidy')
                : __('The payment request could not be processed. Check the balance, amount, and pending payments.', 'daytidy'),
        ]);
    }

    public static function canPay(int $booking): bool
    {
        $terms = DepositPayments::terms($booking);
        if (!$terms || (CheckoutReservation::hasCheckoutHold($booking) && !(new CheckoutReservation())->isOpen($booking)))
            return false;
        $amounts = DepositPayments::amounts($booking);
        $gateway = DepositPayments::gateway($terms['gateway']);
        return $gateway && $gateway->enabled() && $amounts['outstanding_balance'] > 0 && !$amounts['requires_review'];
    }

    private function canEdit(int $id): bool
    {
        return $id > 0 && get_post_type($id) === Booking::PT && current_user_can('edit_post', $id);
    }

    private function value(array $data, string $key): string
    {
        return is_string($data[$key] ?? null) ? sanitize_text_field(wp_unslash($data[$key])) : '';
    }
}
