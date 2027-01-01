<?php

/**
 * Sends rendered HTML email via wp_mail and queues deferred sends.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Email;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Email\Port\EmailQueueRepositoryInterface;
use AmeliaStay\Infrastructure\WP\Options\PluginSettings;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
/**
 * Single entry point for outbound email.
 */
class EmailService
{
    /**
     * Template renderer.
     *
     * @var EmailRenderer
     */
    private \AmeliaStay\Infrastructure\Email\EmailRenderer $renderer;
    /**
     * Queue persistence.
     *
     * @var EmailQueueRepositoryInterface
     */
    private EmailQueueRepositoryInterface $queue_repository;
    /**
     * Constructor.
     *
     * @param EmailRenderer                 $renderer         Template renderer.
     * @param EmailQueueRepositoryInterface $queue_repository Queue persistence.
     */
    public function __construct(\AmeliaStay\Infrastructure\Email\EmailRenderer $renderer, EmailQueueRepositoryInterface $queue_repository)
    {
        $this->renderer = $renderer;
        $this->queue_repository = $queue_repository;
    }
    /**
     * Render and send an email immediately. The unverified-payment notice renders through its
     * own class.
     *
     * @param string               $template_key Logical template identifier.
     * @param string               $recipient    Recipient mailbox.
     * @param array<string, mixed> $merge_fields Mustache merge data.
     * @param int                  $property_id  Property scope.
     */
    public function send(string $template_key, string $recipient, array $merge_fields, int $property_id = 0): bool
    {
        $rendered = \AmeliaStay\Infrastructure\WP\Translations\Emails\EmailLocaleScope::run(fn(): \AmeliaStay\Infrastructure\Email\RenderedEmail => \AmeliaStay\Infrastructure\Email\UnverifiedPaymentStaffEmail::TEMPLATE_KEY === $template_key ? (new \AmeliaStay\Infrastructure\Email\UnverifiedPaymentStaffEmail($this->renderer))->render($property_id, $merge_fields) : $this->renderer->render($template_key, $property_id, $merge_fields));
        return $this->send_rendered($rendered, $recipient);
    }
    /**
     * Send an already rendered email through the shared HTML transport.
     *
     * @param RenderedEmail $rendered Rendered subject and branded body.
     * @param string        $recipient Recipient mailbox.
     */
    public function send_rendered(\AmeliaStay\Infrastructure\Email\RenderedEmail $rendered, string $recipient): bool
    {
        $headers = $this->build_headers();
        $content_type_cb = static function (): string {
            return 'text/html';
        };
        \add_filter('wp_mail_content_type', $content_type_cb, 10, 1);
        try {
            return \wp_mail($recipient, $rendered->subject(), $rendered->body_html(), $headers);
        } finally {
            \remove_filter('wp_mail_content_type', $content_type_cb, 10);
        }
    }
    /**
     * Enqueue an email for later delivery.
     *
     * @param string               $template_key Logical template identifier.
     * @param string               $recipient    Recipient mailbox.
     * @param array<string, mixed> $merge_fields Mustache merge data.
     * @param int                  $property_id  Property scope.
     * @param DateTimeInterface    $scheduled_at When to send (normalized to stored UTC string).
     * @param int|null             $booking_id   Optional booking reference.
     */
    public function queue(string $template_key, string $recipient, array $merge_fields, int $property_id, DateTimeInterface $scheduled_at, ?int $booking_id = null): void
    {
        // Not DateTimeImmutable::createFromInterface(): it does not exist on PHP 7.4, which the
        // release build supports. The UTC wall time depends on the instant only.
        $scheduled_utc = (new DateTimeImmutable('@' . $scheduled_at->getTimestamp()))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $this->queue_repository->enqueue($booking_id, $property_id, $template_key, $recipient, $merge_fields, $scheduled_utc);
    }
    /**
     * Build outbound mail headers.
     *
     * @return string[]
     */
    private function build_headers(): array
    {
        $settings = PluginSettings::load();
        $sender_name = $settings->sender_name;
        if ('' === \trim($sender_name)) {
            $sender_name = \wp_specialchars_decode((string) \get_bloginfo('name'), \ENT_QUOTES);
        }
        $reply_to = $settings->reply_to;
        if ('' === \trim($reply_to)) {
            $reply_to = (string) \get_option('admin_email');
        }
        $from_email = (string) \get_option('admin_email');
        return array('From: ' . $this->format_mailbox($sender_name, $from_email), 'Reply-To: ' . $reply_to);
    }
    /**
     * Format a RFC-like From mailbox string.
     *
     * @param string $name  Display name.
     * @param string $email Mailbox address.
     */
    private function format_mailbox(string $name, string $email): string
    {
        $name = \trim(\wp_strip_all_tags($name));
        $email = \trim($email);
        if ('' === $name) {
            return $email;
        }
        return '"' . \str_replace('"', "'", $name) . '" <' . $email . '>';
    }
}
