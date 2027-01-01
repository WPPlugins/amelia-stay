<?php

/**
 * Sanitizes sensitive log context values.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Logger;

defined( 'ABSPATH' ) || exit;

/**
 * Redacts sensitive fields before writing logs.
 */
final class LogSanitizer
{
    /**
     * Placeholder used for fully redacted values.
     */
    private const REDACTED_PLACEHOLDER = '[redacted]';
    /**
     * Keys that should be fully redacted.
     *
     * @var string[]
     */
    private const REDACTED_KEYS = array('id_document', 'document_number', 'id_document_number', 'guest_id_document', 'password', 'pass', 'pwd', 'cvv', 'cvc', 'card', 'credit_card', 'card_number', 'pan', 'token', 'export_token', 'access_token', 'secret', 'client_secret', 'api_key', 'apikey', 'authorization', 'bearer');
    /**
     * Keys that should be email-masked.
     *
     * @var string[]
     */
    private const EMAIL_KEYS = array('email', 'email_address');
    /**
     * Sanitize context payload recursively.
     *
     * @param array<string,mixed> $context Raw log context.
     *
     * @return array<string,mixed>
     */
    public function sanitize_context(array $context): array
    {
        $sanitized = array();
        foreach ($context as $key => $value) {
            $key_string = (string) $key;
            $sanitized[$key_string] = $this->sanitize_value($value, \strtolower($key_string));
        }
        return $sanitized;
    }
    /**
     * Redact sensitive values in a free-form log message.
     *
     * @param string $message Raw message.
     */
    public function sanitize_message(string $message): string
    {
        $masked = $this->mask_key_value_pairs($message);
        $masked = $this->mask_email_addresses_in_text($masked);
        return $this->mask_credit_card_numbers($masked);
    }
    /**
     * Sanitize a single value.
     *
     * @param mixed       $value Log value.
     * @param string|null $key   Optional normalized key.
     *
     * @return mixed
     */
    private function sanitize_value($value, ?string $key = null)
    {
        $normalized_key = null !== $key ? \strtolower($key) : null;
        if ($this->is_redacted_key($normalized_key)) {
            return self::REDACTED_PLACEHOLDER;
        }
        if ($value instanceof \Throwable) {
            return $this->sanitize_value($this->throwable_to_array($value), $key);
        }
        if (\is_object($value)) {
            return $this->sanitize_value($this->convert_object($value), $key);
        }
        if (\is_array($value)) {
            return $this->sanitize_array_value($value);
        }
        if ($this->is_email_key($normalized_key) && \is_scalar($value)) {
            return $this->mask_email_address((string) $value);
        }
        if (\is_string($value)) {
            return $this->sanitize_message($value);
        }
        return $value;
    }
    /**
     * Convert a Throwable to an array suitable for recursive sanitization.
     *
     * @param \Throwable $e Exception or error.
     *
     * @return array<string,mixed>
     */
    private function throwable_to_array(\Throwable $e): array
    {
        $trace = \array_map(static function (array $frame): array {
            unset($frame['args']);
            return $frame;
        }, $e->getTrace());
        $data = array('message' => $e->getMessage(), 'code' => $e->getCode(), 'file' => $e->getFile(), 'line' => $e->getLine(), 'trace' => $trace);
        $previous = $e->getPrevious();
        if (null !== $previous) {
            $data['previous'] = $this->throwable_to_array($previous);
        }
        return $data;
    }
    /**
     * Convert an object to an array or string for recursive sanitization.
     *
     * @param object $value Object to convert.
     *
     * @return mixed Array or string representation.
     */
    private function convert_object(object $value)
    {
        if ($value instanceof \JsonSerializable) {
            try {
                $serialized = $value->jsonSerialize();
                return $serialized;
            } catch (\Throwable $e) {
                return array('__unserializable_object' => \get_class($value), 'reason' => 'jsonSerialize_failed');
            }
        }
        if (\method_exists($value, '__toString')) {
            try {
                return $value->__toString();
            } catch (\Throwable $e) {
                return '<unserializable object: ' . \get_class($value) . '>';
            }
        }
        return (array) $value;
    }
    /**
     * Sanitize an array value by recursing into each element.
     *
     * @param array<mixed,mixed> $value Array to sanitize.
     *
     * @return array<mixed,mixed>
     */
    private function sanitize_array_value(array $value): array
    {
        $sanitized = array();
        foreach ($value as $nested_key => $nested_value) {
            $nested_key_string = \is_string($nested_key) ? $nested_key : (string) $nested_key;
            $sanitized[$nested_key] = $this->sanitize_value($nested_value, \strtolower($nested_key_string));
        }
        return $sanitized;
    }
    /**
     * Check whether a key should be redacted.
     *
     * The key is tokenised on non-alphanumeric boundaries so that compound
     * field names such as "user_password" correctly match "password" while
     * unrelated words like "discard_reason" do not match "card".
     *
     * @param string|null $key Context key.
     */
    private function is_redacted_key(?string $key): bool
    {
        if (null === $key) {
            return \false;
        }
        $tokens = \preg_split('/[^a-z0-9]+/', \strtolower($key), -1, \PREG_SPLIT_NO_EMPTY);
        if (!\is_array($tokens) || array() === $tokens) {
            return \false;
        }
        // Match each sensitive key (single- or multi-word) as a bounded token sequence inside the
        // normalized key, so `x_api_key`, `stripe_api_key`, and `export_token` all redact.
        $joined = '_' . \implode('_', $tokens) . '_';
        foreach (self::REDACTED_KEYS as $sensitive_key) {
            if (\false !== \strpos($joined, '_' . $sensitive_key . '_')) {
                return \true;
            }
        }
        return \false;
    }
    /**
     * Check whether a key is an email field.
     *
     * @param string|null $key Context key.
     */
    private function is_email_key(?string $key): bool
    {
        if (null === $key) {
            return \false;
        }
        return \in_array($key, self::EMAIL_KEYS, \true);
    }
    /**
     * Redact values for well-known credential keys found inside free-form text.
     *
     * Handles both URL/form-encoded key=value pairs and JSON-like "key":"value"
     * fragments. Matching is case-insensitive.
     *
     * @param string $text Input text.
     */
    private function mask_key_value_pairs(string $text): string
    {
        $sorted = self::REDACTED_KEYS;
        \usort($sorted, static fn(string $a, string $b): int => \strlen($b) - \strlen($a));
        $keys = \implode('|', \array_map(static fn(string $k): string => \preg_quote($k, '/'), $sorted));
        // URL/query and form-encoded format, e.g. password=secret123.
        $text = (string) \preg_replace('/\b(' . $keys . ')\s*=\s*[^\s&,;]*/i', '$1=' . self::REDACTED_PLACEHOLDER, $text);
        // JSON-like key/value pairs, e.g. "password":"value".
        $text = (string) \preg_replace('/"(' . $keys . ')"\s*:\s*"[^"]*"/i', '"$1":"' . self::REDACTED_PLACEHOLDER . '"', $text);
        // JSON numeric values, e.g. "cvv": 123.
        $text = (string) \preg_replace('/"(' . $keys . ')"\s*:\s*(\d+)/i', '"$1":"' . self::REDACTED_PLACEHOLDER . '"', $text);
        return $text;
    }
    /**
     * Mask a single email address.
     *
     * @param string $email Email value.
     */
    private function mask_email_address(string $email): string
    {
        $parts = \explode('@', $email);
        if (2 !== \count($parts) || '' === $parts[0]) {
            return '[redacted-email]';
        }
        $local_part = $parts[0];
        $domain = $parts[1];
        return \substr($local_part, 0, 1) . '***@' . $domain;
    }
    /**
     * Mask all emails found in arbitrary text.
     *
     * @param string $text Input text.
     */
    private function mask_email_addresses_in_text(string $text): string
    {
        return (string) \preg_replace_callback('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', function (array $matches): string {
            return $this->mask_email_address($matches[0]);
        }, $text);
    }
    /**
     * Mask credit-card-like values while preserving the last 4 digits.
     *
     * @param string $text Input text.
     */
    private function mask_credit_card_numbers(string $text): string
    {
        return (string) \preg_replace_callback('/\b(?:\d[ -]*?){13,19}\b/', static function (array $matches): string {
            $digits_only = (string) \preg_replace('/\D+/', '', $matches[0]);
            if (\strlen($digits_only) < 13 || \strlen($digits_only) > 19) {
                return $matches[0];
            }
            $last_four = \substr($digits_only, -4);
            return '****-****-****-' . $last_four;
        }, $text);
    }
}
