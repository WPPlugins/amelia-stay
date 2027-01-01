<?php

/**
 * AI platform response.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\AiSetup\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * Outcome of one call to the Melograno AI Platform: the HTTP status and the decoded JSON body,
 * or a transport failure (status 0) with a synthetic error in the platform's own error shape.
 */
final class AiPlatformResponse
{
    /** Platform unreachable, timed out or answered with something that is not JSON. */
    public const ERROR_UNREACHABLE = 'AI_UNAVAILABLE_UNREACHABLE';
    /**
     * HTTP status (0 = transport failure).
     *
     * @var int
     */
    private int $status;
    /**
     * Decoded body.
     *
     * @var array<string,mixed>
     */
    private array $body;
    /**
     * Constructor.
     *
     * @param int                 $status HTTP status.
     * @param array<string,mixed> $body   Decoded body.
     */
    public function __construct(int $status, array $body)
    {
        $this->status = $status;
        $this->body = $body;
    }
    /**
     * The platform could not be reached.
     *
     * @param string $message Message.
     */
    public static function unreachable(string $message = 'The AI service could not be reached.'): self
    {
        return self::error(0, self::ERROR_UNREACHABLE, $message);
    }
    /**
     * A plugin-side error in the platform's own error shape, so callers handle one format.
     *
     * @param int                 $status  HTTP status.
     * @param string              $code    Error code.
     * @param string              $message Message.
     * @param array<string,mixed> $details Details.
     */
    public static function error(int $status, string $code, string $message, array $details = array()): self
    {
        $error = array('code' => $code, 'message' => $message);
        if (array() !== $details) {
            $error['details'] = $details;
        }
        return new self($status, array('error' => $error));
    }
    /**
     * HTTP status.
     */
    public function status(): int
    {
        return $this->status;
    }
    /**
     * Decoded body.
     *
     * @return array<string,mixed>
     */
    public function body(): array
    {
        return $this->body;
    }
    /**
     * Whether the call succeeded.
     */
    public function is_success(): bool
    {
        return $this->status >= 200 && $this->status < 300 && !isset($this->body['error']);
    }
    /**
     * Error code, or null on success.
     */
    public function error_code(): ?string
    {
        if ($this->is_success()) {
            return null;
        }
        $code = $this->body['error']['code'] ?? null;
        return is_string($code) ? $code : 'INTERNAL';
    }
    /**
     * Error message.
     */
    public function error_message(): string
    {
        $message = $this->body['error']['message'] ?? null;
        return is_string($message) ? $message : 'Unexpected response from the AI service.';
    }
    /**
     * Error details.
     *
     * @return array<string,mixed>
     */
    public function error_details(): array
    {
        $details = $this->body['error']['details'] ?? null;
        return is_array($details) ? $details : array();
    }
}
