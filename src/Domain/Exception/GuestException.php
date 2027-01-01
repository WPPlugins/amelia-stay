<?php

/**
 * Guest domain exception.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Exception;

defined( 'ABSPATH' ) || exit;

use Throwable;
/**
 * Thrown for guest validation, conflicts, and not-found cases.
 */
final class GuestException extends \AmeliaStay\Domain\Exception\DomainException
{
    /**
     * Constructor.
     *
     * @param string               $message  Error message.
     * @param string               $code     Machine-readable code.
     * @param int                  $status   HTTP status.
     * @param array<string, mixed> $data     Structured data.
     * @param Throwable|null       $previous Previous exception.
     */
    public function __construct(string $message = 'Guest operation failed.', string $code = 'ameliastay_guest_validation_failed', int $status = 422, array $data = array(), ?Throwable $previous = null)
    {
        parent::__construct($message, $code, $status, $data, 0, $previous);
    }
    /**
     * Guest not found.
     */
    public static function not_found(): self
    {
        return new self('Guest not found.', 'ameliastay_guest_not_found', 404);
    }
    /**
     * Duplicate email for property (manual create).
     */
    public static function email_exists(): self
    {
        return new self('A guest with this email already exists for this property.', 'ameliastay_guest_email_exists', 422, array('field' => 'email'));
    }
    /**
     * Guest PII cannot be written because the stored encryption key cannot read existing guest data.
     */
    public static function pii_key_unavailable(): self
    {
        return new self('Guest data cannot be saved because the guest data encryption key is unavailable. Contact the site administrator.', 'ameliastay_pii_key_unavailable', 503);
    }
    /**
     * Invalid email in payload.
     */
    public static function invalid_email(): self
    {
        return new self('The email address is not valid.', 'ameliastay_guest_invalid_email', 422, array('field' => 'email'));
    }
    /**
     * Report a validation error without the submitted value.
     *
     * @param string $field Field.
     * @param string $reason Reason.
     */
    public static function invalid_id_document(string $field, string $reason): self
    {
        return new self('Invalid ID document.', 'ameliastay_guest_validation_failed', 422, compact('field', 'reason'));
    }
}
