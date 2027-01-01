<?php

/**
 * Validation of bank transfer settings writes.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Payment;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Payment\Service\BankAccountNumberRule;
use AmeliaStay\Domain\Payment\ValueObject\BankTransferSettings;
/**
 * Applies the submitted fields to the stored settings and collects every field error.
 *
 * Omitted fields keep their stored value. Nothing is thrown.
 */
final class BankTransferSettingsValidator
{
    /**
     * Fields that must be filled before guests can be offered bank transfer.
     *
     * @var list<string>
     */
    private const REQUIRED_WHEN_ENABLED = array('account_holder', 'account_number');
    /**
     * Validate a partial update.
     *
     * @param BankTransferSettings $current Stored settings.
     * @param array<string, mixed> $input   Submitted values keyed by field name; null means omitted.
     *
     * @return array{settings: BankTransferSettings, errors: list<array{field: string, message: string}>}
     */
    public function validate(BankTransferSettings $current, array $input): array
    {
        $values = array();
        $errors = array();
        foreach (\array_keys($current->to_fields()) as $field) {
            if (!isset($input[$field])) {
                continue;
            }
            [$value, $message] = $this->check($field, $input[$field]);
            if (null !== $message) {
                $errors[$field] = $message;
                continue;
            }
            $values[$field] = $value;
        }
        $settings = $current->with_fields($values);
        $errors += $this->missing_details($settings, $errors);
        return array('settings' => $settings, 'errors' => self::as_list($errors));
    }
    /**
     * Check one submitted value.
     *
     * @param string $field Field name.
     * @param mixed  $raw   Submitted value.
     *
     * @return array{0: mixed, 1: string|null} Normalized value and the error message, if any.
     */
    private function check(string $field, $raw): array
    {
        switch ($field) {
            case 'enabled':
                return \is_bool($raw) ? array($raw, null) : array(null, \__('Expected true or false.', 'amelia-stay'));
            case 'account_holder':
            case 'bank_name':
                return $this->single_line($raw);
            case 'account_number':
                return $this->account_number($raw);
            case 'deadline_days':
                return $this->deadline_days($raw);
            case 'deadline_basis':
                return \in_array($raw, BankTransferSettings::DEADLINE_BASES, \true) ? array($raw, null) : array(null, \__('Choose days after booking or days before arrival.', 'amelia-stay'));
            default:
                return $this->instructions($raw);
        }
    }
    /**
     * A name on one line.
     *
     * @param mixed $raw Submitted value.
     *
     * @return array{0: string|null, 1: string|null}
     */
    private function single_line($raw): array
    {
        if (!\is_string($raw)) {
            return array(null, \__('Expected text.', 'amelia-stay'));
        }
        $value = \trim((string) \preg_replace('/\s+/', ' ', \sanitize_text_field($raw)));
        if (\mb_strlen($value) > BankTransferSettings::MAX_NAME_LENGTH) {
            return array(null, \sprintf(
                /* translators: %d: maximum number of characters. */
                \__('Use at most %d characters.', 'amelia-stay'),
                BankTransferSettings::MAX_NAME_LENGTH
            ));
        }
        return array($value, null);
    }
    /**
     * IBAN or local account number.
     *
     * @param mixed $raw Submitted value.
     *
     * @return array{0: string|null, 1: string|null}
     */
    private function account_number($raw): array
    {
        if (!\is_string($raw)) {
            return array(null, \__('Expected text.', 'amelia-stay'));
        }
        $value = \trim((string) \preg_replace('/\s+/', ' ', $raw));
        if (\mb_strlen($value) > BankTransferSettings::MAX_ACCOUNT_NUMBER_LENGTH) {
            return array(null, \sprintf(
                /* translators: %d: maximum number of characters. */
                \__('Use at most %d characters.', 'amelia-stay'),
                BankTransferSettings::MAX_ACCOUNT_NUMBER_LENGTH
            ));
        }
        if (!BankAccountNumberRule::has_allowed_characters($value)) {
            return array(null, \__('Use only letters, digits, spaces, hyphens and slashes.', 'amelia-stay'));
        }
        if (!BankAccountNumberRule::has_valid_checksum($value)) {
            return array(null, \__('This IBAN is not valid. Check it for typing errors.', 'amelia-stay'));
        }
        return array($value, null);
    }
    /**
     * Whole number of days inside the allowed range.
     *
     * @param mixed $raw Submitted value.
     *
     * @return array{0: int|null, 1: string|null}
     */
    private function deadline_days($raw): array
    {
        $is_whole = \is_int($raw) || \is_string($raw) && \ctype_digit($raw);
        $days = $is_whole ? (int) $raw : 0;
        if ($days < BankTransferSettings::MIN_DEADLINE_DAYS || $days > BankTransferSettings::MAX_DEADLINE_DAYS) {
            return array(null, \sprintf(
                /* translators: 1: minimum number of days, 2: maximum number of days. */
                \__('Enter a whole number of days between %1$d and %2$d.', 'amelia-stay'),
                BankTransferSettings::MIN_DEADLINE_DAYS,
                BankTransferSettings::MAX_DEADLINE_DAYS
            ));
        }
        return array($days, null);
    }
    /**
     * Plain text that keeps its line breaks.
     *
     * @param mixed $raw Submitted value.
     *
     * @return array{0: string|null, 1: string|null}
     */
    private function instructions($raw): array
    {
        if (!\is_string($raw)) {
            return array(null, \__('Expected text.', 'amelia-stay'));
        }
        $value = \sanitize_textarea_field($raw);
        if (\mb_strlen($value) > BankTransferSettings::MAX_INSTRUCTIONS_LENGTH) {
            return array(null, \sprintf(
                /* translators: %d: maximum number of characters. */
                \__('Use at most %d characters.', 'amelia-stay'),
                BankTransferSettings::MAX_INSTRUCTIONS_LENGTH
            ));
        }
        return array($value, null);
    }
    /**
     * Enabled settings need the details a guest must have to make the transfer.
     *
     * @param BankTransferSettings  $settings Settings after the update.
     * @param array<string, string> $errors   Errors found so far, keyed by field.
     *
     * @return array<string, string> One error per missing field that has no error yet.
     */
    private function missing_details(BankTransferSettings $settings, array $errors): array
    {
        if (!$settings->enabled) {
            return array();
        }
        $missing = array();
        $fields = $settings->to_fields();
        foreach (self::REQUIRED_WHEN_ENABLED as $field) {
            if ('' === $fields[$field] && !isset($errors[$field])) {
                $missing[$field] = \__('Required while bank transfer is enabled.', 'amelia-stay');
            }
        }
        return $missing;
    }
    /**
     * Field errors in the shape of the settings REST.
     *
     * @param array<string, string> $errors Messages keyed by field.
     *
     * @return list<array{field: string, message: string}>
     */
    private static function as_list(array $errors): array
    {
        $list = array();
        foreach ($errors as $field => $message) {
            $list[] = array('field' => $field, 'message' => $message);
        }
        return $list;
    }
}
