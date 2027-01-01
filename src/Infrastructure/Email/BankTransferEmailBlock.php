<?php

/**
 * Bank transfer block of the booking confirmation email.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Email;

defined( 'ABSPATH' ) || exit;

/** The transfer instructions, shown while the booking waits for a transfer (AMST-160). */
final class BankTransferEmailBlock
{
    public const TEMPLATE_KEY = 'booking_confirmation';
    /**
     * Instructions shown while the booking waits for a transfer.
     */
    public const HTML = '{{#has_bank_transfer}}
<div style="margin:0 0 24px;padding:14px 16px;background:#fffbeb;border-left:3px solid #f59e0b;">
  <p style="margin:0 0 12px;font-size:14px;color:#555;">{{bank_transfer_summary}}</p>
  <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">
    <tr>
      <td style="padding:6px 0;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">Amount</td>
      <td style="padding:6px 0;font-size:14px;color:#111;font-weight:600;">{{bank_transfer_amount}}</td>
    </tr>
    <tr>
      <td style="padding:6px 0;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">Account holder</td>
      <td style="padding:6px 0;font-size:14px;color:#111;">{{bank_transfer_account_holder}}</td>
    </tr>
    {{#has_bank_transfer_bank_name}}
    <tr>
      <td style="padding:6px 0;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">Bank</td>
      <td style="padding:6px 0;font-size:14px;color:#111;">{{bank_transfer_bank_name}}</td>
    </tr>
    {{/has_bank_transfer_bank_name}}
    <tr>
      <td style="padding:6px 0;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">IBAN / account number</td>
      <td style="padding:6px 0;font-size:14px;color:#111;">{{bank_transfer_account_number}}</td>
    </tr>
    <tr>
      <td style="padding:6px 0;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">Payment reference</td>
      <td style="padding:6px 0;font-size:14px;color:#111;">{{bank_transfer_reference}}</td>
    </tr>
    {{#has_bank_transfer_due_date}}
    <tr>
      <td style="padding:6px 0;font-size:13px;color:#888;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">Pay by</td>
      <td style="padding:6px 0;font-size:14px;color:#111;">{{bank_transfer_due_date}}</td>
    </tr>
    {{/has_bank_transfer_due_date}}
  </table>
  {{#has_bank_transfer_instructions}}
  <p style="margin:12px 0 0;font-size:14px;color:#555;">{{{bank_transfer_instructions_html}}}</p>
  {{/has_bank_transfer_instructions}}
</div>
{{/has_bank_transfer}}';
    /** Instructions with translated labels. */
    public static function html(): string
    {
        $labels = \AmeliaStay\Infrastructure\WP\Translations\Emails\EmailLabels::all();
        return \strtr(self::HTML, array('>Amount<' => '>' . $labels['amount'] . '<', '>Account holder<' => '>' . $labels['account_holder'] . '<', '>Bank<' => '>' . $labels['bank'] . '<', '>IBAN / account number<' => '>' . $labels['iban_account_number'] . '<', '>Payment reference<' => '>' . $labels['payment_reference'] . '<', '>Pay by<' => '>' . $labels['pay_by'] . '<'));
    }
}
