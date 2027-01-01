<?php

/**
 * Code-owned staff notice for a gateway payment that could not be verified.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Email;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Translations\Emails\EmailLabels;
use AmeliaStay\Infrastructure\WP\Translations\Emails\EmailLocaleScope;
/**
 * Queued like any event email and rendered when the queue sends it, with the shared
 * branding.
 */
final class UnverifiedPaymentStaffEmail
{
    /**
     * @var EmailRenderer
     */
    private \AmeliaStay\Infrastructure\Email\EmailRenderer $renderer;
    /** Queue template key; EmailService renders it with this class. */
    public const TEMPLATE_KEY = 'staff_payment_unverified';
    /**
     * Constructor.
     *
     * @param EmailRenderer $renderer Shared branded renderer.
     */
    public function __construct(\AmeliaStay\Infrastructure\Email\EmailRenderer $renderer)
    {
        $this->renderer = $renderer;
    }
    /**
     * Localize and render within the configured email locale.
     *
     * @param int                  $property_id Property scope.
     * @param array<string, mixed> $merge_fields booking_number, guest_name, check_in, check_out, amount, gateway.
     */
    public function render(int $property_id, array $merge_fields): \AmeliaStay\Infrastructure\Email\RenderedEmail
    {
        return EmailLocaleScope::run(function () use ($property_id, $merge_fields): \AmeliaStay\Infrastructure\Email\RenderedEmail {
            $replacements = array();
            foreach (EmailLabels::all() as $slug => $label) {
                $replacements['@@' . $slug . '@@'] = $label;
            }
            return $this->renderer->render_template(self::TEMPLATE_KEY, array('subject' => \strtr('@@staff_unverified_payment_subject@@', $replacements), 'body_html' => \strtr(self::body(), $replacements)), $property_id, $merge_fields);
        });
    }
    /** Inner HTML; every merge value uses escaped double braces. */
    private static function body(): string
    {
        return '<h1 style="margin:0 0 8px;font-size:22px;font-weight:600;color:#111;">@@staff_unverified_payment_subject@@</h1>
<p style="margin:0 0 24px;font-size:15px;color:#555;">@@staff_unverified_payment_intro@@</p>
<p style="margin:0 0 24px;font-size:15px;color:#555;">@@staff_unverified_payment_outcome@@</p>
<p style="margin:0 0 24px;font-size:15px;color:#555;">@@staff_unverified_payment_action@@</p>';
    }
}
