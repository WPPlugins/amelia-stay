<?php

/**
 * Code-owned staff notice for a captured payment on a lost booking.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Email;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Translations\Emails\EmailLabels;
use AmeliaStay\Infrastructure\WP\Translations\Emails\EmailLocaleScope;
/** Rendered and sent at once, with the shared branding. */
final class LatePaymentStaffEmail
{
    /**
     * @var EmailRenderer
     */
    private \AmeliaStay\Infrastructure\Email\EmailRenderer $renderer;
    /** Template key the email has in the filter of {@see EmailRenderer}. */
    public const TEMPLATE_KEY = 'staff_late_payment';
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
     * The reason sentence comes from the catalog, keyed by the `reason` code
     * (`cancelled` or `hold_expired`), so the email has one translated source.
     *
     * @param int                  $property_id Property scope.
     * @param array<string, mixed> $merge_fields Booking and payment data with a `reason` code.
     */
    public function render(int $property_id, array $merge_fields): \AmeliaStay\Infrastructure\Email\RenderedEmail
    {
        return EmailLocaleScope::run(function () use ($property_id, $merge_fields): \AmeliaStay\Infrastructure\Email\RenderedEmail {
            $labels = EmailLabels::all();
            $replacements = array();
            foreach ($labels as $slug => $label) {
                $replacements['@@' . $slug . '@@'] = $label;
            }
            $reason_slug = 'hold_expired' === ($merge_fields['reason'] ?? '') ? 'staff_late_payment_reason_hold_expired' : 'staff_late_payment_reason_cancelled';
            $merge_fields['reason_text'] = $labels[$reason_slug];
            return $this->renderer->render_template(self::TEMPLATE_KEY, array('subject' => \strtr('@@staff_late_payment_subject@@', $replacements), 'body_html' => \strtr(self::body(), $replacements)), $property_id, $merge_fields);
        });
    }
    /** Inner HTML; every merge value uses escaped double braces. */
    private static function body(): string
    {
        return '<h1 style="margin:0 0 8px;font-size:22px;font-weight:600;color:#111;">@@staff_late_payment_heading@@</h1>
<p style="margin:0 0 24px;font-size:15px;color:#555;">@@staff_late_payment_intro@@</p>
<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin-bottom:24px;">
  <tr style="background:#f5f5f5;">
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@booking_reference@@</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;">#{{booking_number}}</td>
  </tr>
  <tr>
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@guest@@</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;">{{guest_name}}</td>
  </tr>
  <tr style="background:#f5f5f5;">
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@guest_email@@</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;">{{guest_email}}</td>
  </tr>
  <tr>
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@check_in@@</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;">{{check_in_date}}</td>
  </tr>
  <tr style="background:#f5f5f5;">
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@check_out@@</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;">{{check_out_date}}</td>
  </tr>
  <tr>
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@amount_received@@</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;">{{amount_received}}</td>
  </tr>
  <tr style="background:#f5f5f5;">
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@gateway@@</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;">{{gateway_label}}</td>
  </tr>
  <tr>
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@reason@@</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;">{{reason_text}}</td>
  </tr>
</table>
{{#amount_unverified}}
<p style="margin:0 0 24px;font-size:15px;color:#555;">@@staff_late_payment_amount_unverified@@</p>
{{/amount_unverified}}
<p style="margin:0 0 24px;font-size:15px;color:#555;">@@staff_late_payment_action@@</p>
<p><a href="{{booking_admin_url}}" style="display:inline-block;padding:12px 20px;background:#111;color:#fff;text-decoration:none;">@@staff_late_payment_button@@</a></p>';
    }
}
