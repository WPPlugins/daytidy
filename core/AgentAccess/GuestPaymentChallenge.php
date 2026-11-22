<?php

namespace DayTidy\AgentAccess;

use DayTidy\Application\ServiceError;
use stdClass;

/** HTTP Payment authentication for the existing, email-verified guest continuation. */
final class GuestPaymentChallenge
{
    /** @param array<string, mixed> $request */
    public static function header(array $request, string $operation): string
    {
        $parameters = [];
        foreach (self::challenge($request, $operation) as $name => $value)
            $parameters[] = $name . '="' . $value . '"';
        return 'Payment ' . implode(', ', $parameters);
    }

    /** @param array<string, mixed> $request */
    public static function credential(string $header, array $request, string $operation): string
    {
        if (strtotime($request['expires_at']) <= time()) throw new ServiceError(ServiceError::QUOTE_EXPIRED);
        if (strlen($header) > 8192 || !preg_match('/^Payment ([a-zA-Z0-9_-]+)$/iD', $header, $match))
            throw new ServiceError('payment_authorization_invalid');
        $json = base64_decode(strtr($match[1], '-_', '+/'), true);
        $credential = Canonical::parse($json === false ? '' : $json);
        if (!($credential->challenge ?? null) instanceof stdClass || !($credential->payload ?? null) instanceof stdClass)
            throw new ServiceError('payment_authorization_invalid');
        $expected = self::challenge($request, $operation);
        if (Canonical::encode($credential->challenge) !== Canonical::encode((object) $expected)
            || !is_string($credential->payload->spt ?? null)
            || !preg_match('/^spt_[a-zA-Z0-9]{1,128}$/D', $credential->payload->spt))
            throw new ServiceError('payment_authorization_invalid');

        return $credential->payload->spt;
    }

    public static function receipt(string $reference, int $paidAt): string
    {
        return self::encode((object) ['method' => 'stripe', 'reference' => $reference, 'status' => 'success',
            'timestamp' => gmdate('Y-m-d\TH:i:s\Z', $paidAt)]);
    }

    /**
     * @param array<string, mixed> $request
     * @return array<string, string>
     */
    private static function challenge(array $request, string $operation): array
    {
        $details = (object) [
            'amount' => (string) $request['amount_minor'], 'currency' => $request['currency'], 'decimals' => 2,
            'description' => 'DayTidy booking ' . $request['shared_metadata']['daytidy_quote'],
            'externalId' => $operation,
            'methodDetails' => (object) [
                'networkId' => $request['seller_profile'], 'paymentMethodTypes' => ['card'],
                'metadata' => (object) $request['shared_metadata'],
            ],
        ];
        $realm = (string) wp_parse_url(Site::origin(), PHP_URL_HOST);
        $encoded = self::encode($details);
        $expires = $request['expires_at'];
        $fields = [$realm, 'stripe', 'charge', $encoded, $expires, '', ''];
        $id = self::base64url(hash_hmac('sha256', implode('|', $fields), wp_salt('secure_auth'), true));
        return ['id' => $id, 'realm' => $realm, 'method' => 'stripe', 'intent' => 'charge',
            'request' => $encoded, 'expires' => $expires];
    }

    private static function encode(stdClass $data): string
    {
        return self::base64url(Canonical::encode($data));
    }

    private static function base64url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
