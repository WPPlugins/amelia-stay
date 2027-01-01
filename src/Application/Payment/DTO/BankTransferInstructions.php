<?php

/**
 * What a guest needs to pay a booking by bank transfer.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Payment\ValueObject\BankTransferSettings;
/**
 * One set of instructions for the confirmation step and the confirmation email (AMST-160).
 */
final class BankTransferInstructions
{
    /**
     * @var int
     * @readonly
     */
    public int $amount_cents;
    /**
     * @var string
     * @readonly
     */
    public string $currency;
    /**
     * @var string
     * @readonly
     */
    public string $payment_reference;
    /**
     * @var string|null
     * @readonly
     */
    public ?string $due_date;
    /**
     * @var BankTransferSettings
     * @readonly
     */
    public BankTransferSettings $account;
    /**
     * @var string
     * @readonly
     */
    public string $instructions;
    /**
     * @var string
     * @readonly
     */
    public string $summary;
    /**
     * @var string
     * @readonly
     */
    public string $amount_label;
    /**
     * @var string
     * @readonly
     */
    public string $due_date_label;
    /**
     * Constructor.
     *
     * @param int                  $amount_cents      Amount of the expected transfer.
     * @param string               $currency          Booking currency code.
     * @param string               $payment_reference Reference the guest puts on the transfer: the booking number.
     * @param string|null          $due_date          Date to pay by (Y-m-d, property timezone); null when none was promised.
     * @param BankTransferSettings $account           Account holder, bank name and account number as stored now.
     * @param string               $instructions      Extra text from the property; may be empty.
     * @param string               $summary           Generated sentence with the amount, the date and the reference.
     * @param string               $amount_label      Amount as guests read it, in the configured price format, e.g. "€202.50".
     * @param string               $due_date_label    Due date in the site's date format; empty without a due date.
     */
    public function __construct(int $amount_cents, string $currency, string $payment_reference, ?string $due_date, BankTransferSettings $account, string $instructions, string $summary, string $amount_label, string $due_date_label)
    {
        $this->amount_cents = $amount_cents;
        $this->currency = $currency;
        $this->payment_reference = $payment_reference;
        $this->due_date = $due_date;
        $this->account = $account;
        $this->instructions = $instructions;
        $this->summary = $summary;
        $this->amount_label = $amount_label;
        $this->due_date_label = $due_date_label;
    }
    /**
     * Guest-facing booking data.
     *
     * @return array{amount_cents: int, currency: string, payment_reference: string, due_date: string|null, account_holder: string, bank_name: string, account_number: string, instructions: string, summary: string}
     */
    public function to_array(): array
    {
        return array('amount_cents' => $this->amount_cents, 'currency' => $this->currency, 'payment_reference' => $this->payment_reference, 'due_date' => $this->due_date, 'account_holder' => $this->account->account_holder, 'bank_name' => $this->account->bank_name, 'account_number' => $this->account->account_number, 'instructions' => $this->instructions, 'summary' => $this->summary);
    }
}
