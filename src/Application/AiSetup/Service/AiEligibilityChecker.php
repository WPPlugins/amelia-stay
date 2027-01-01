<?php

/**
 * AI setup eligibility.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\AiSetup\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AiSetup\Port\AiSiteInfoInterface;
/**
 * Whether the platform can register this site: it fetches `<origin>/?rest_route=/ameliastay/v1/public/ai/verify`,
 * which WordPress answers with any permalink setting, so only the front page has to be at the origin
 * root (not a subdirectory install). A site it cannot reach from outside (localhost, a .test host,
 * plain http) is eligible too: the platform registers it without the fetch, on a smaller budget, and
 * refuses where such sites are not allowed.
 */
final class AiEligibilityChecker
{
    /**
     * @var AiSiteInfoInterface
     * @readonly
     */
    private AiSiteInfoInterface $site_info;
    /**
     * Constructor.
     *
     * @param AiSiteInfoInterface $site_info Site facts.
     */
    public function __construct(AiSiteInfoInterface $site_info)
    {
        $this->site_info = $site_info;
    }
    /**
     * Why this site cannot be registered with the platform, or null when it can.
     */
    public function reason(): ?string
    {
        $origin = \wp_parse_url($this->site_info->site_origin());
        if (!self::is_bare_origin($origin)) {
            return 'invalid_origin';
        }
        $home_path = (string) \wp_parse_url($this->site_info->home_url(), \PHP_URL_PATH);
        if ('' !== trim($home_path, '/')) {
            return 'subdirectory_install';
        }
        return null;
    }
    /**
     * Scheme and host only.
     *
     * @param mixed $origin wp_parse_url() result.
     */
    private static function is_bare_origin($origin): bool
    {
        return is_array($origin) && !empty($origin['host']) && in_array($origin['scheme'] ?? '', array('http', 'https'), \true) && in_array($origin['path'] ?? '', array('', '/'), \true) && !isset($origin['query']);
    }
}
