<?php

/**
 * AI setup product identity.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\AiSetup;

defined( 'ABSPATH' ) || exit;

/**
 * How this plugin is known on the Melograno AI Platform: the same `ameliastay` identifier it uses
 * for its REST namespace, options and filters.
 */
final class AiSetupProduct
{
    public const PRODUCT = 'ameliastay';
    public const AGENT_ID = 'ameliastay.setup.v1';
    public const FEATURE = 'welcome_setup';
    /** Version of the consent text shown in the admin; the browser must echo it back. */
    public const TERMS_VERSION = '2026-11';
    /** Identifier of this plugin without an add-on, in the service's own words; every registration needs one. */
    public const DEFAULT_PLAN = 'lite';
    /** Errors after which a new credential is needed. */
    public const REAUTH_ERRORS = array('TOKEN_EXPIRED', 'TOKEN_INVALID', 'INSTALLATION_NOT_VERIFIED', 'UNAUTHENTICATED');
    public const ERROR_CONSENT_REQUIRED = 'CONSENT_REQUIRED';
    public const ERROR_NOT_ELIGIBLE = 'SITE_NOT_ELIGIBLE';
    public const ERROR_NOT_CONNECTED = 'INSTALLATION_NOT_VERIFIED';
    public const ERROR_REAUTH_LIMIT = 'AI_UNAVAILABLE_REAUTH_LIMIT';
    /**
     * Unix time as the ISO 8601 UTC string the platform uses.
     *
     * @param int $timestamp Unix time.
     */
    public static function iso(int $timestamp): string
    {
        return gmdate('Y-m-d\TH:i:s\Z', $timestamp);
    }
}
