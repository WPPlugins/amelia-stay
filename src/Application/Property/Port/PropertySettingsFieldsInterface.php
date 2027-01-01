<?php

/**
 * Property setting fields a module adds.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Property\Port;

defined( 'ABSPATH' ) || exit;

/** Extends the property settings object of the admin REST API: accepted, checked and returned fields. */
interface PropertySettingsFieldsInterface
{
    /**
     * Setting keys the module adds to requests and responses.
     *
     * @return list<string>
     */
    public function keys(): array;
    /**
     * Checked and normalized values of the added keys present in a request.
     *
     * @param array<string, mixed> $input Submitted settings.
     * @return array<string, mixed>
     */
    public function normalize(array $input): array;
}
