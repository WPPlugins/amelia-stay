<?php

/**
 * Optional module contract: email types and default email templates the module owns.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Module;

defined( 'ABSPATH' ) || exit;

/**
 * A module that implements it owns the types of the emails only it sends: the email queue sends
 * queued rows of exactly the types core and the registered modules own. Emails render from the
 * default templates in code; a module that stores rows of its templates binds
 * {@see \AmeliaStay\Infrastructure\Email\Port\EmailTemplateSourceInterface}.
 */
interface EmailTemplateProviderInterface
{
    /**
     * Queue and template keys of the emails the module sends.
     *
     * @return list<string>
     */
    public function email_types(): array;
    /**
     * Default templates in the current locale.
     *
     * @param array<string, string> $labels Core email labels in the current locale (shared table headings and the like).
     * @return list<array{template_key: string, subject: string, body_html: string}>
     */
    public function default_email_templates(array $labels): array;
}
