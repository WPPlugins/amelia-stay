<?php

/**
 * Where the email renderer gets a template from.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Email\Port;

defined( 'ABSPATH' ) || exit;

/**
 * Core binds the templates in its code; a module that stores templates of its own emails
 * decorates that binding.
 */
interface EmailTemplateSourceInterface
{
    /**
     * Template in the current locale, worded for one email.
     *
     * @param string               $template_key Logical template identifier.
     * @param int                  $property_id  Property the email is about, 0 for none.
     * @param array<string, mixed> $merge_fields Merge fields of the email.
     * @return array{subject: string, body_html: string}|null Null when the email has no template and must not be sent.
     */
    public function find(string $template_key, int $property_id, array $merge_fields): ?array;
}
