<?php

/**
 * Result of rendering a subject + HTML body (inner content before optional shell).
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Email;

defined( 'ABSPATH' ) || exit;

/**
 * Immutable email payload after Mustache rendering.
 */
final class RenderedEmail
{
    /**
     * Rendered email subject line.
     *
     * @var string
     */
    private string $subject;
    /**
     * Rendered HTML body (including branding shell when applied).
     *
     * @var string
     */
    private string $body_html;
    /**
     * Constructor.
     *
     * @param string $subject   Rendered subject line.
     * @param string $body_html Rendered HTML body.
     */
    public function __construct(string $subject, string $body_html)
    {
        $this->subject = $subject;
        $this->body_html = $body_html;
    }
    /**
     * Rendered subject line.
     */
    public function subject(): string
    {
        return $this->subject;
    }
    /**
     * Rendered HTML body.
     */
    public function body_html(): string
    {
        return $this->body_html;
    }
}
