<?php

/**
 * Renders Mustache templates into subject + HTML body.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Email;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Email\Port\EmailTemplateSourceInterface;
use AmeliaStayVendor\Mustache\Engine as MustacheEngine;
/**
 * Takes the template of an email, renders Mustache, then applies the branding shell.
 */
class EmailRenderer
{
    /**
     * Where the templates come from.
     *
     * @var EmailTemplateSourceInterface
     */
    private EmailTemplateSourceInterface $templates;
    /**
     * Branding shell resolver.
     *
     * @var PropertyEmailBrandingResolver
     */
    private \AmeliaStay\Infrastructure\Email\PropertyEmailBrandingResolver $branding;
    /**
     * Mustache engine for the HTML body (values are HTML-escaped).
     *
     * @var MustacheEngine
     */
    private MustacheEngine $mustache;
    /**
     * Mustache engine for the subject, a plain-text header (values are not HTML-escaped).
     *
     * @var MustacheEngine
     */
    private MustacheEngine $subject_mustache;
    /**
     * Constructor.
     *
     * @param EmailTemplateSourceInterface  $templates Template source.
     * @param PropertyEmailBrandingResolver $branding    Branding resolver.
     * @param MustacheEngine|null           $mustache   Optional engine override.
     */
    public function __construct(EmailTemplateSourceInterface $templates, \AmeliaStay\Infrastructure\Email\PropertyEmailBrandingResolver $branding, ?MustacheEngine $mustache = null)
    {
        $this->templates = $templates;
        $this->branding = $branding;
        $this->mustache = $mustache ?? new MustacheEngine();
        $this->subject_mustache = new MustacheEngine(array('escape' => array(self::class, 'plain_text')));
    }
    /**
     * Render a template into subject + HTML body.
     *
     * @param string               $template_key Logical template identifier.
     * @param int                  $property_id  Property scope.
     * @param array<string, mixed> $merge_fields Mustache merge data.
     *
     * @throws TemplateNotFoundException When the email has no template.
     */
    public function render(string $template_key, int $property_id, array $merge_fields): \AmeliaStay\Infrastructure\Email\RenderedEmail
    {
        $template = $this->templates->find($template_key, $property_id, $merge_fields);
        if (null === $template) {
            throw \AmeliaStay\Infrastructure\Email\TemplateNotFoundException::for_key(\sanitize_key($template_key), \absint($property_id));
        }
        return $this->render_template($template_key, $template, $property_id, $merge_fields);
    }
    /**
     * Render a given template with the merge data and the branding shell.
     *
     * @param string                                    $template_key Logical template identifier.
     * @param array{subject: string, body_html: string} $template     Mustache subject and inner HTML.
     * @param int                                       $property_id  Property scope.
     * @param array<string, mixed>                      $merge_fields Mustache data.
     */
    public function render_template(string $template_key, array $template, int $property_id, array $merge_fields): \AmeliaStay\Infrastructure\Email\RenderedEmail
    {
        $template = self::filtered($template_key, $template, $property_id, $merge_fields);
        $subject = $this->render_subject($template['subject'], $merge_fields);
        $inner_body = $this->mustache->render($template['body_html'], $merge_fields);
        $full_body = $this->branding->wrap_inner_html($property_id, $inner_body);
        return new \AmeliaStay\Infrastructure\Email\RenderedEmail($subject, $full_body);
    }
    /**
     * Template after the site's own code; an answer without two strings is ignored.
     *
     * @param string                                    $template_key Logical template identifier.
     * @param array{subject: string, body_html: string} $template     Template in the language of the email.
     * @param int                                       $property_id  Property scope.
     * @param array<string, mixed>                      $merge_fields Mustache data.
     * @return array{subject: string, body_html: string}
     */
    private static function filtered(string $template_key, array $template, int $property_id, array $merge_fields): array
    {
        /**
         * Filters the subject and the text of an email before the booking data is filled in.
         *
         * Both are Mustache templates in the site language: `{{guest_name}}` prints a merge field
         * and `{{#has_deposit}}…{{/has_deposit}}` a part that depends on one. The body is the HTML
         * between the header and the footer of the email; it replaces the default completely, the
         * bank transfer details of a confirmation included.
         *
         * @param array{subject: string, body_html: string} $template     Default template.
         * @param string                                    $template_key `booking_confirmation`, `cancellation_confirmation`,
         *                                                                `staff_booking_confirmation`, `staff_payment_unverified`
         *                                                                or `staff_late_payment`.
         * @param int                                       $property_id  Property the email is about, 0 for none.
         * @param array<string, mixed>                      $merge_fields Values the template can use.
         */
        $filtered = \apply_filters('ameliastay_email_template', $template, $template_key, $property_id, $merge_fields);
        if (!\is_array($filtered) || !\is_string($filtered['subject'] ?? null) || !\is_string($filtered['body_html'] ?? null)) {
            return $template;
        }
        return array('subject' => $filtered['subject'], 'body_html' => $filtered['body_html']);
    }
    /**
     * Mustache escape for plain-text output: the value as it is, without HTML entities.
     *
     * @param mixed $value Resolved merge value.
     */
    public static function plain_text($value): string
    {
        return \is_scalar($value) || \is_object($value) && \method_exists($value, '__toString') ? (string) $value : '';
    }
    /**
     * Render the subject as a single-line plain-text header.
     *
     * Merge values keep characters such as & " < > as typed, and a line break (from the template
     * or a merge value) becomes a space, so no value can start another mail header.
     *
     * @param string               $subject Subject template.
     * @param array<string, mixed> $merged  Merge data.
     */
    private function render_subject(string $subject, array $merged): string
    {
        $rendered = $this->subject_mustache->render($subject, $merged);
        return \trim((string) \preg_replace('/\s*[\r\n]+\s*/', ' ', $rendered));
    }
}
