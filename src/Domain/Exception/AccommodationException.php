<?php

/**
 * Accommodation domain exception.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Exception;

defined( 'ABSPATH' ) || exit;

use Throwable;
/**
 * Thrown for accommodation validation, conflicts, and not-found cases.
 */
final class AccommodationException extends \AmeliaStay\Domain\Exception\DomainException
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
    public function __construct(string $message = 'Accommodation operation failed.', string $code = 'ameliastay_accommodation_invalid_field', int $status = 422, array $data = array(), ?Throwable $previous = null)
    {
        parent::__construct($message, $code, $status, $data, 0, $previous);
    }
    /**
     * The request carries a field nobody reads.
     *
     * @param string $field Request field.
     */
    public static function unsupported_field(string $field): self
    {
        return new self(\sprintf(
            /* translators: %s: request field name. */
            \__('This request contains a field that is not supported: %s.', 'amelia-stay'),
            $field
        ), 'ameliastay_unsupported_field', 400, array('field' => $field));
    }
    /**
     * Bulk create: duplicate accommodation numbers within the same request.
     *
     * @param array<int, string> $duplicate_values Numbers that appear more than once.
     */
    public static function for_bulk_duplicate_numbers(array $duplicate_values): self
    {
        return new self('Duplicate accommodation numbers in bulk request.', 'ameliastay_accommodation_bulk_conflict', 422, array('conflicting_numbers' => $duplicate_values));
    }
    /**
     * Bulk create: one or more numbers already exist for the property.
     *
     * @param array<int, string> $conflicting_numbers Existing accommodation numbers.
     */
    public static function for_bulk_numbers_already_exist(array $conflicting_numbers): self
    {
        return new self('One or more accommodation numbers already exist for this property.', 'ameliastay_accommodation_bulk_conflict', 422, array('conflicting_numbers' => $conflicting_numbers));
    }
    /**
     * Bulk insert failed after rollback (non-domain error).
     *
     * @param Throwable $previous Original failure.
     */
    public static function for_bulk_persistence_failure(Throwable $previous): self
    {
        return new self('Could not persist accommodation batch.', 'ameliastay_accommodation_persistence_error', 500, array(), $previous);
    }
    /**
     * Service-period persistence failed after rollback.
     *
     * @param string    $message  Translated and escaped user-facing message.
     * @param Throwable $previous Original persistence failure.
     */
    public static function for_service_period_persistence_failure(string $message, Throwable $previous): self
    {
        return new self($message, 'ameliastay_service_period_persistence_error', 500, array(), $previous);
    }
    /**
     * Accommodation deletion failed after rollback.
     *
     * @param string    $message  Translated and escaped user-facing message.
     * @param Throwable $previous Original persistence failure.
     */
    public static function for_deletion_failure(string $message, Throwable $previous): self
    {
        return new self($message, 'ameliastay_accommodation_delete_failed', 500, array(), $previous);
    }
}
