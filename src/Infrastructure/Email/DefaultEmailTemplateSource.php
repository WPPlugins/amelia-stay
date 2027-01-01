<?php

/**
 * Email templates from the plugin's code.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Email;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Email\Port\EmailTemplateSourceInterface;
/** Answers with the default template of {@see DefaultEmailTemplates}. */
final class DefaultEmailTemplateSource implements EmailTemplateSourceInterface
{
    /**
     * {@inheritDoc}
     *
     * @param string               $template_key Logical template identifier.
     * @param int                  $property_id  Property the email is about; every property has the same template.
     * @param array<string, mixed> $merge_fields Merge fields of the email.
     */
    public function find(string $template_key, int $property_id, array $merge_fields): ?array
    {
        unset($property_id);
        foreach (\AmeliaStay\Infrastructure\Email\DefaultEmailTemplates::for_merge_fields($merge_fields) as $template) {
            if ($template_key === $template['template_key']) {
                return array('subject' => $template['subject'], 'body_html' => $template['body_html']);
            }
        }
        return null;
    }
}
