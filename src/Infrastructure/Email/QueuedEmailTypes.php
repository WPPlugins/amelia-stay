<?php

/**
 * Email types the queue sends.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Email;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Infrastructure\Module\EmailTemplateProviderInterface;
/**
 * The emails core sends plus the types the registered modules own.
 *
 * Every template key passed to {@see EmailService::queue()} must be listed here or by the module
 * that queues it; a row of any other type is never read.
 */
final class QueuedEmailTypes
{
    /** Guest email sent when a booking is cancelled. */
    public const CANCELLATION_CONFIRMATION = 'cancellation_confirmation';
    /** Staff email sent when a booking is confirmed. */
    public const STAFF_BOOKING_CONFIRMATION = 'staff_booking_confirmation';
    /** Emails core sends. */
    public const CORE = array(\AmeliaStay\Infrastructure\Email\BankTransferEmailBlock::TEMPLATE_KEY, self::CANCELLATION_CONFIRMATION, self::STAFF_BOOKING_CONFIRMATION, \AmeliaStay\Infrastructure\Email\UnverifiedPaymentStaffEmail::TEMPLATE_KEY);
    /**
     * Core types first, then those of each registered module.
     *
     * @return list<string>
     */
    public static function all(): array
    {
        $types = array(self::CORE);
        foreach (ContainerFactory::get_module_registry()->all() as $module) {
            if ($module instanceof EmailTemplateProviderInterface) {
                $types[] = $module->email_types();
            }
        }
        return \array_values(\array_unique(\array_merge(...$types)));
    }
}
