<?php

/**
 * Default email templates assembled from the email string catalog.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Email;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Infrastructure\Module\EmailTemplateProviderInterface;
use AmeliaStay\Infrastructure\WP\Translations\Emails\EmailLabels;
/**
 * Builds the source and translated Mustache templates: the plugin's own event emails, followed
 * by the templates of the modules accepted on the blog ({@see EmailTemplateProviderInterface}).
 */
final class DefaultEmailTemplates
{
    /**
     * Default templates in the current locale, worded for one email's merge fields.
     *
     * A deposit that covers the whole total is a full prepayment and is never called a
     * deposit (AMST-38 §8.4): while it is still owed, the outstanding sentence asks for a
     * payment.
     *
     * @param array<string, mixed> $merge_fields Merge fields of the email.
     *
     * @return list<array{template_key: string, subject: string, body_html: string}>
     */
    public static function for_merge_fields(array $merge_fields): array
    {
        $labels = EmailLabels::all();
        if (\true === ($merge_fields['is_full_prepayment'] ?? \false)) {
            $labels['deposit_outstanding'] = $labels['payment_outstanding'];
        }
        return self::build($labels);
    }
    /**
     * Every default template with its catalog markers replaced by the given labels.
     *
     * @param array<string, string> $labels Label text by catalog slug.
     *
     * @return list<array{template_key: string, subject: string, body_html: string}>
     */
    private static function build(array $labels): array
    {
        $templates = self::own($labels);
        foreach (self::providers() as $provider) {
            foreach ($provider->default_email_templates($labels) as $template) {
                $templates[] = $template;
            }
        }
        return $templates;
    }
    /**
     * Modules of the blog that add default templates.
     *
     * @return list<EmailTemplateProviderInterface>
     */
    private static function providers(): array
    {
        $providers = array();
        foreach (ContainerFactory::get_module_registry()->all() as $module) {
            if ($module instanceof EmailTemplateProviderInterface) {
                $providers[] = $module;
            }
        }
        return $providers;
    }
    /**
     * The plugin's own default templates with their catalog markers replaced by the given labels.
     *
     * @param array<string, string> $labels Label text by catalog slug.
     *
     * @return list<array{template_key: string, subject: string, body_html: string}>
     */
    private static function own(array $labels): array
    {
        return array(array('template_key' => \AmeliaStay\Infrastructure\Email\BankTransferEmailBlock::TEMPLATE_KEY, 'subject' => self::localize('@@confirmation_subject@@', $labels), 'body_html' => self::localize(self::booking_confirmation_body(), $labels + array('bank_transfer_block' => \AmeliaStay\Infrastructure\Email\BankTransferEmailBlock::html()))), array('template_key' => \AmeliaStay\Infrastructure\Email\QueuedEmailTypes::CANCELLATION_CONFIRMATION, 'subject' => self::localize('@@cancellation_subject@@', $labels), 'body_html' => self::localize(self::cancellation_confirmation_body(), $labels)), array('template_key' => \AmeliaStay\Infrastructure\Email\QueuedEmailTypes::STAFF_BOOKING_CONFIRMATION, 'subject' => self::localize('@@staff_subject@@', $labels), 'body_html' => self::localize(self::staff_body(), $labels)));
    }
    /**
     * Default HTML body for booking confirmation. While a transfer is expected, its instructions replace the deposit notice.
     *
     * @return string
     */
    private static function booking_confirmation_body(): string
    {
        return '<h1 style="margin:0 0 8px;font-size:22px;font-weight:600;color:#111;">@@confirmation_heading@@</h1>
<p style="margin:0 0 24px;font-size:15px;color:#555;">@@confirmation_intro@@</p>

<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin-bottom:24px;">
  <tr style="background:#f5f5f5;">
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@booking_reference@@</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;font-weight:600;">#{{booking_number}}</td>
  </tr>
  <tr>
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@accommodation@@</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;">{{accommodation_type}}</td>
  </tr>
  <tr style="background:#f5f5f5;">
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@check_in@@</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;">{{check_in_date}}</td>
  </tr>
  <tr>
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@check_out@@</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;">{{check_out_date}}</td>
  </tr>
  <tr style="background:#f5f5f5;">
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@nights@@</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;">{{nights}}</td>
  </tr>
  {{#has_los_discount}}
  <tr>
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@long_stay_discount@@ · {{los_discount_label}}</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;">{{los_discount_amount}}</td>
  </tr>
  {{/has_los_discount}}
  {{#has_coupon}}
  <tr>
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@promo_code@@ · {{coupon_code}}</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;">{{coupon_amount}}</td>
  </tr>
  {{/has_coupon}}
  {{#has_extras}}
  <tr>
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@extras@@ · {{extras_list}}</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;">{{extras_amount}}</td>
  </tr>
  {{/has_extras}}
  <tr>
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@total@@</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;font-weight:600;">{{total_amount}}</td>
  </tr>
</table>

@@bank_transfer_block@@
{{^has_bank_transfer}}
{{#has_deposit}}
<p style="margin:0 0 24px;font-size:14px;color:#555;padding:14px 16px;background:#fffbeb;border-left:3px solid #f59e0b;">{{#deposit_received}}@@deposit_received@@
{{#has_balance_due}}{{#has_balance_due_date}}@@balance_by_date@@{{/has_balance_due_date}}{{^has_balance_due_date}}@@balance_at_property@@{{/has_balance_due_date}}{{/has_balance_due}}
{{^has_balance_due}}@@paid_in_full@@{{/has_balance_due}}
{{/deposit_received}}{{^deposit_received}}@@deposit_outstanding@@{{/deposit_received}}</p>
{{/has_deposit}}
{{/has_bank_transfer}}

<p style="margin:0 0 8px;font-size:13px;color:#888;">@@cancellation_policy@@</p>
<p style="margin:0 0 24px;font-size:14px;color:#555;">{{cancellation_policy}}</p>
';
    }
    /**
     * Default HTML body for cancellation confirmation.
     *
     * @return string
     */
    private static function cancellation_confirmation_body(): string
    {
        return '<h1 style="margin:0 0 8px;font-size:22px;font-weight:600;color:#111;">@@cancellation_heading@@</h1>
<p style="margin:0 0 24px;font-size:15px;color:#555;">@@cancellation_intro@@</p>

<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin-bottom:24px;">
  <tr style="background:#f5f5f5;">
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@booking_reference@@</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;font-weight:600;">#{{booking_number}}</td>
  </tr>
  <tr>
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@accommodation@@</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;">{{accommodation_type}}</td>
  </tr>
  <tr style="background:#f5f5f5;">
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@check_in@@</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;">{{check_in_date}}</td>
  </tr>
  <tr>
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@check_out@@</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;">{{check_out_date}}</td>
  </tr>
</table>

<p style="margin:0 0 8px;font-size:13px;color:#888;">@@cancellation_policy_applied@@</p>
<p style="margin:0 0 24px;font-size:14px;color:#555;">{{cancellation_policy}}</p>

{{#has_cancellation_fee}}
<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin-bottom:24px;">
  <tr style="background:#f5f5f5;">
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@cancellation_fee@@</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;font-weight:600;">{{cancellation_fee}}</td>
  </tr>
  {{#has_refund}}
  <tr>
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@refund@@</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;">{{refund_amount}}</td>
  </tr>
  {{/has_refund}}
  {{#has_amount_due}}
  <tr>
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@amount_still_owed@@</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;font-weight:600;">{{amount_due}}</td>
  </tr>
  {{/has_amount_due}}
</table>
{{/has_cancellation_fee}}
{{^has_cancellation_fee}}
{{#has_refund}}
<p style="margin:0 0 24px;font-size:14px;color:#555;">@@cancellation_refund@@</p>
{{/has_refund}}
{{/has_cancellation_fee}}
{{#has_amount_due}}
<p style="margin:0 0 24px;font-size:14px;color:#555;">@@cancellation_amount_due@@</p>
{{/has_amount_due}}

<p style="margin:0 0 24px;font-size:14px;color:#555;">@@cancellation_contact@@</p>

<p style="margin:0;font-size:14px;color:#555;">@@cancellation_closing@@</p>';
    }
    /** Staff-specific summary in the shared branding shell. */
    private static function staff_body(): string
    {
        return '<h1 style="margin:0 0 8px;font-size:22px;font-weight:600;color:#111;">@@staff_heading@@</h1>
<p style="margin:0 0 24px;font-size:15px;color:#555;">@@staff_intro@@</p>
<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin-bottom:24px;">
  <tr style="background:#f5f5f5;">
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@booking_reference@@</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;font-weight:600;">#{{booking_number}}</td>
  </tr>
  <tr>
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@guest@@</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;">{{guest_name}}</td>
  </tr>
  <tr style="background:#f5f5f5;">
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@accommodation@@</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;">{{accommodation_type}}</td>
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
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@nights@@</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;">{{nights}}</td>
  </tr>
  {{#has_los_discount}}
  <tr>
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@long_stay_discount@@ · {{los_discount_label}}</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;">{{los_discount_amount}}</td>
  </tr>
  {{/has_los_discount}}
  {{#has_coupon}}
  <tr>
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@promo_code@@ · {{coupon_code}}</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;">{{coupon_amount}}</td>
  </tr>
  {{/has_coupon}}
  {{#has_extras}}
  <tr>
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@extras@@ · {{extras_list}}</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;">{{extras_amount}}</td>
  </tr>
  {{/has_extras}}
  <tr style="background:#f5f5f5;">
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@total@@</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;font-weight:600;">{{total_amount}}</td>
  </tr>
  <tr>
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@paid@@</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;">{{amount_paid}}</td>
  </tr>
  <tr style="background:#f5f5f5;">
    <td style="padding:10px 14px;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">@@balance_due@@</td>
    <td style="padding:10px 14px;font-size:14px;color:#111;">{{balance_due_amount}}</td>
  </tr>
</table>';
    }
    /**
     * Replace catalog markers without interpreting Mustache merge fields.
     *
     * @param string                $html   Template skeleton.
     * @param array<string, string> $labels Label text by catalog slug.
     */
    public static function localize(string $html, array $labels): string
    {
        $replacements = array();
        foreach ($labels as $slug => $label) {
            $replacements['@@' . $slug . '@@'] = $label;
        }
        return \strtr($html, $replacements);
    }
}
