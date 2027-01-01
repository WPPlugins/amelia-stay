<?php

/**
 * Core bank transfer checkout contribution.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Payment\ValueObject\BankTransferSettings;
use AmeliaStay\Domain\Property\Service\PropertyPayloadNormalizer;
/** Bank transfer is available independently of every online gateway. */
final class BankTransferPaymentMethod
{
    /**
     * Stable position after today's online payment cards.
     *
     * @var int
     */
    public const CARD_ORDER = 4;
    /**
     * Read an offered bank transfer method from core property settings.
     *
     * @param array<string,mixed> $row Property data.
     */
    public static function from_row(array $row): ?BankTransferSettings
    {
        $settings = BankTransferSettings::from_settings(PropertyPayloadNormalizer::decode_settings_value($row['settings'] ?? null));
        return $settings->is_offered() ? $settings : null;
    }
    /**
     * Public terms; account details are disclosed only with a booking (AMST-160).
     *
     * @param BankTransferSettings $settings Offered method.
     * @return array{method:string,deadline_days:int,deadline_basis:string}
     */
    public static function public_config(BankTransferSettings $settings): array
    {
        return array('method' => 'bank_transfer', 'deadline_days' => $settings->deadline_days, 'deadline_basis' => $settings->deadline_basis);
    }
}
