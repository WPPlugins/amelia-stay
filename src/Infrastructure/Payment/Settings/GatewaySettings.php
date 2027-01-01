<?php

/**
 * Settings contract of one payment gateway.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * What the Settings REST needs to read, validate, store and remove one gateway's settings.
 *
 * Rows are the gateway columns of `amst_properties`; secrets cross this boundary
 * in plaintext only inside the request that sends or masks them.
 */
interface GatewaySettings
{
    /**
     * Property columns the other methods read from the row.
     *
     * @return list<string>
     */
    public function property_columns(): array;
    /**
     * Request field that carries the gateway secret.
     */
    public function secret_field(): string;
    /**
     * Plaintext of the stored secret.
     *
     * @param array<string, mixed> $row Stored gateway columns.
     * @return string|null Null when no secret is stored or it can no longer be decrypted.
     */
    public function stored_secret(array $row): ?string;
    /**
     * Validate the sent fields against each other and against the stored values.
     *
     * @param array<string, mixed> $input         Request fields; null means not sent.
     * @param array<string, mixed> $row           Stored gateway columns.
     * @param string|null          $stored_secret Plaintext of the stored secret, when readable.
     */
    public function validate(array $input, array $row, ?string $stored_secret): \AmeliaStay\Infrastructure\Payment\Settings\GatewaySettingsValidation;
    /**
     * Column updates for the accepted values; only sent fields produce a column.
     *
     * A gateway may add columns that must not outlive a replaced credential, so
     * that they change in the same write as the credential itself.
     *
     * @param array<string, bool|string> $values Accepted values keyed by request field.
     * @param array<string, mixed>       $row    Stored gateway columns before the write.
     * @return array<string, int|string>
     */
    public function columns(array $values, array $row): array;
    /**
     * Column updates that remove the stored credentials and switch the gateway off.
     *
     * @return array<string, int|string|null>
     */
    public function disconnect_columns(): array;
    /**
     * Bring what the gateway itself holds for the property in line with the stored
     * credentials, after a save or a removal has been written.
     *
     * Must not throw: the credentials are already stored.
     *
     * @param int                  $property_id     Property ID.
     * @param array<string, mixed> $row             Gateway columns as stored after the write.
     * @param string|null          $previous_secret Plaintext of the secret before the write, when readable.
     * @param string|null          $secret          Plaintext of the secret after the write; null when none is stored or readable.
     * @return array<string, int|string> Further column updates.
     */
    public function after_write(int $property_id, array $row, ?string $previous_secret, ?string $secret): array;
    /**
     * Response body for a row.
     *
     * @param array<string, mixed> $row    Gateway columns as stored after the request.
     * @param string|null          $secret Plaintext of the stored secret, when readable.
     * @return array<string, mixed>
     */
    public function payload(array $row, ?string $secret): array;
}
