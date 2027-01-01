<?php

/**
 * Builds branding shell context from `amst_properties` (or site defaults).
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Email;

defined( 'ABSPATH' ) || exit;

/**
 * Resolves the logo, address and contact lines of the property for HTML email shells.
 *
 * Reads what Property › General saves: the logo, contact email, phone and website of the
 * settings JSON and the address columns.
 */
final class PropertyEmailBrandingResolver
{
    /** Header behind the property name. */
    private const NAME_HEADER_STYLE = 'padding:20px 24px;background:#1a1a2e;color:#fff;';
    /** Header behind a logo: white, because most logos are drawn for a light background. */
    private const LOGO_HEADER_STYLE = 'padding:20px 24px;background:#ffffff;border-bottom:1px solid #e5e7eb;';
    /** Largest logo in the email, in CSS pixels. */
    private const LOGO_MAX_WIDTH = 240;
    private const LOGO_MAX_HEIGHT = 56;
    private const FOOTER_LINE_STYLE = 'margin:8px 0 0;font-size:13px;color:#888;';
    /**
     * WordPress database object (or test double).
     *
     * @var object
     */
    private object $wpdb;
    /**
     * Fully qualified properties table name.
     *
     * @var string
     */
    private string $properties_table;
    /**
     * Per-request cache of loaded property rows.
     *
     * @var array<int, array<string, mixed>|null>
     */
    private array $property_row_cache = array();
    /**
     * Constructor.
     *
     * @param object $wpdb WordPress database object or test double.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
        $this->properties_table = $wpdb->prefix . 'amst_properties';
    }
    /**
     * Wrap Mustache-rendered inner HTML in a branded shell (PHP only, not Mustache).
     *
     * @param int    $property_id Property scope (0 = site-level shell).
     * @param string $inner_html  Rendered Mustache body fragment.
     */
    public function wrap_inner_html(int $property_id, string $inner_html): string
    {
        $site_name = \wp_specialchars_decode((string) \get_bloginfo('name'), \ENT_QUOTES);
        if (0 >= $property_id) {
            return $this->minimal_shell($inner_html, $site_name);
        }
        $row = $this->get_property_row($property_id);
        if (null === $row) {
            return $this->minimal_shell($inner_html, $site_name);
        }
        return $this->full_property_shell($row, $inner_html, $site_name);
    }
    /**
     * Build a shell when no property branding is available.
     *
     * @param string $inner_html Rendered Mustache body fragment.
     * @param string $site_name  Site display name.
     */
    private function minimal_shell(string $inner_html, string $site_name): string
    {
        return $this->build_shell(self::header_row('', self::NAME_HEADER_STYLE), $site_name, '', $inner_html);
    }
    /**
     * Build a shell from a loaded property row.
     *
     * @param array<string, mixed> $row         Property row.
     * @param string               $inner_html  Rendered Mustache body fragment.
     * @param string               $site_name   Site display name fallback.
     */
    private function full_property_shell(array $row, string $inner_html, string $site_name): string
    {
        $settings = $this->settings_from_property_row($row);
        $property_name = isset($row['name']) ? (string) $row['name'] : $site_name;
        $logo = $this->logo_image($settings, $property_name);
        $header = '' !== $logo ? self::header_row($logo, self::LOGO_HEADER_STYLE) : self::header_row('<div style="font-size:20px;font-weight:600;color:#fff;">' . \esc_html($property_name) . '</div>', self::NAME_HEADER_STYLE);
        return $this->build_shell($header, $property_name, $this->format_address($row), $inner_html, $this->contact_paragraph($settings));
    }
    /**
     * Decode settings JSON from a property row.
     *
     * @param array<string, mixed> $row Property row.
     * @return array<string, mixed>
     */
    private function settings_from_property_row(array $row): array
    {
        if (!isset($row['settings']) || !\is_string($row['settings']) || '' === $row['settings']) {
            return array();
        }
        $decoded = \json_decode($row['settings'], \true);
        return \is_array($decoded) ? $decoded : array();
    }
    /**
     * Logo saved in Property › General, or an empty string without one or when its file is gone.
     *
     * Width and height are attributes because Outlook ignores `max-height`.
     *
     * @param array<string, mixed> $settings      Decoded property settings JSON.
     * @param string               $property_name Property display name, the alternative text.
     */
    private function logo_image(array $settings, string $property_name): string
    {
        $attachment_id = $settings['logo_attachment_id'] ?? null;
        if (!\is_numeric($attachment_id) || 1 > (int) $attachment_id) {
            return '';
        }
        $image = \wp_get_attachment_image_src((int) $attachment_id, 'medium');
        if (!\is_array($image)) {
            return '';
        }
        $url = \esc_url((string) ($image[0] ?? ''));
        if ('' === $url) {
            return '';
        }
        return '<img src="' . $url . '" alt="' . \esc_attr($property_name) . '"' . self::logo_size((int) ($image[1] ?? 0), (int) ($image[2] ?? 0)) . ' style="display:block;max-width:100%;border:0;font-size:20px;font-weight:600;color:#1a1a2e;" />';
    }
    /**
     * Size attributes that fit the logo into the header without enlarging it.
     *
     * @param int $width  Image width in pixels, 0 when unknown.
     * @param int $height Image height in pixels, 0 when unknown.
     */
    private static function logo_size(int $width, int $height): string
    {
        if (1 > $width || 1 > $height) {
            return ' height="' . self::LOGO_MAX_HEIGHT . '"';
        }
        $scale = \min(1, self::LOGO_MAX_WIDTH / $width, self::LOGO_MAX_HEIGHT / $height);
        return \sprintf(' width="%d" height="%d"', \max(1, (int) \round($width * $scale)), \max(1, (int) \round($height * $scale)));
    }
    /**
     * Footer paragraph with the phone, email and website guests can use, one per line.
     *
     * @param array<string, mixed> $settings Decoded property settings JSON.
     */
    private function contact_paragraph(array $settings): string
    {
        $phone = self::setting_text($settings, 'contact_phone');
        $email = self::setting_text($settings, 'contact_email');
        $website = self::setting_text($settings, 'website_url');
        $lines = array(\esc_html($phone), '' !== $email ? self::footer_link('mailto:' . $email, $email) : '', '' !== $website ? self::footer_link($website, $website) : '');
        $lines = \array_filter($lines, static fn(string $line): bool => '' !== $line);
        return array() === $lines ? '' : '<p style="' . self::FOOTER_LINE_STYLE . '">' . \implode('<br />', $lines) . '</p>';
    }
    /**
     * Footer link in the colour of the text around it.
     *
     * @param string $url  Link target.
     * @param string $text Link text.
     */
    private static function footer_link(string $url, string $text): string
    {
        return '<a href="' . \esc_url($url) . '" style="color:#888;">' . \esc_html($text) . '</a>';
    }
    /**
     * Trimmed text setting, or an empty string.
     *
     * @param array<string, mixed> $settings Decoded property settings JSON.
     * @param string               $key      Setting key.
     */
    private static function setting_text(array $settings, string $key): string
    {
        return isset($settings[$key]) && \is_string($settings[$key]) ? \trim($settings[$key]) : '';
    }
    /**
     * Format address lines for the email footer.
     *
     * @param array<string, mixed> $row Property row.
     */
    private function format_address(array $row): string
    {
        $parts = array_values(array_filter(array($this->trim_row_value($row, 'address_line_1'), $this->trim_row_value($row, 'address_line_2'), $this->compose_city_state_postal_country($this->trim_row_value($row, 'city'), $this->trim_row_value($row, 'state_province'), $this->trim_row_value($row, 'postal_code'), $this->trim_row_value($row, 'country_code'))), static fn(string $line): bool => '' !== $line));
        return \implode("\n", $parts);
    }
    /**
     * Read and trim a scalar row value.
     *
     * @param array<string, mixed> $row Property row.
     * @param string               $key Row key.
     */
    private function trim_row_value(array $row, string $key): string
    {
        $value = isset($row[$key]) ? \trim((string) $row[$key]) : '';
        return '-' === $value && \in_array($key, array('address_line_1', 'city'), \true) ? '' : $value;
    }
    /**
     * Compose trailing address line from location pieces.
     *
     * @param string $city   City.
     * @param string $state  State/province.
     * @param string $postal Postal code.
     * @param string $cc     Country code.
     */
    private function compose_city_state_postal_country(string $city, string $state, string $postal, string $cc): string
    {
        $city_state = \implode(', ', array_values(array_filter(array($city, $state), static fn(string $part): bool => '' !== $part)));
        $city_state_postal = \implode(' ', array_values(array_filter(array($city_state, $postal), static fn(string $part): bool => '' !== $part)));
        return \implode(', ', array_values(array_filter(array($city_state_postal, $cc), static fn(string $part): bool => '' !== $part)));
    }
    /**
     * Load a property row for branding context.
     *
     * @param int $property_id Property identifier.
     * @return array<string, mixed>|null
     */
    private function get_property_row(int $property_id): ?array
    {
        if (\array_key_exists($property_id, $this->property_row_cache)) {
            return $this->property_row_cache[$property_id];
        }
        $this->property_row_cache[$property_id] = $this->load_property_row($property_id);
        return $this->property_row_cache[$property_id];
    }
    /**
     * Load a property row for branding context.
     *
     * @param int $property_id Property identifier.
     * @return array<string, mixed>|null
     */
    private function load_property_row(int $property_id): ?array
    {
        $wpdb = $this->wpdb;
        $row = $wpdb->get_row($wpdb->prepare('SELECT name, address_line_1, address_line_2, city, state_province, postal_code, country_code, settings
				FROM %i WHERE id = %d AND status <> %s LIMIT 1', $this->properties_table, $property_id, 'deleted'), \ARRAY_A);
        return \is_array($row) ? $row : null;
    }
    /**
     * Header row of the shell.
     *
     * @param string $content Header HTML (may be empty).
     * @param string $style   Cell style.
     */
    private static function header_row(string $content, string $style): string
    {
        return '<tr><td style="' . $style . '">' . $content . '</td></tr>';
    }
    /**
     * Build the outer HTML shell around inner content.
     *
     * @param string $header_row          Header row HTML.
     * @param string $footer_name         Property or site name for footer.
     * @param string $footer_address      Multi-line address text.
     * @param string $inner_html          Rendered Mustache body fragment.
     * @param string $footer_extra_html   Optional extra footer HTML fragment.
     */
    private function build_shell(string $header_row, string $footer_name, string $footer_address, string $inner_html, string $footer_extra_html = ''): string
    {
        $unsub = \esc_html__('You are receiving this email because of a reservation or account activity at our property.', 'amelia-stay');
        $safe_inner_html = $this->sanitize_html_fragment($inner_html);
        $safe_footer_extra_html = $this->sanitize_html_fragment($footer_extra_html);
        return '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />' . '<meta name="viewport" content="width=device-width, initial-scale=1.0" /></head><body style="margin:0;padding:0;background:#f4f4f5;">' . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f4f5;padding:24px 12px;">' . '<tr><td align="center">' . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:8px;overflow:hidden;">' . $header_row . '<tr><td style="padding:28px 24px 8px;">' . $safe_inner_html . '</td></tr>' . '<tr><td style="padding:16px 24px 28px;border-top:1px solid #e5e7eb;">' . '<p style="margin:0;font-size:13px;color:#888;">' . \esc_html($footer_name) . '</p>' . ('' !== $footer_address ? '<p style="' . self::FOOTER_LINE_STYLE . '">' . \nl2br(\esc_html($footer_address)) . '</p>' : '') . $safe_footer_extra_html . '<p style="margin:16px 0 0;font-size:12px;color:#aaa;">' . $unsub . '</p>' . '</td></tr></table></td></tr></table></body></html>';
    }
    /**
     * Restrict rendered HTML fragments to an email-safe allowlist.
     *
     * @param string $html Rendered fragment.
     */
    private function sanitize_html_fragment(string $html): string
    {
        if ('' === $html) {
            return '';
        }
        $allowed_html = array('a' => array('href' => \true, 'target' => \true, 'rel' => \true, 'title' => \true, 'style' => \true), 'br' => array(), 'div' => array('style' => \true), 'em' => array('style' => \true), 'h1' => array('style' => \true), 'h2' => array('style' => \true), 'h3' => array('style' => \true), 'img' => array('src' => \true, 'alt' => \true, 'width' => \true, 'height' => \true, 'style' => \true), 'li' => array('style' => \true), 'ol' => array('style' => \true), 'p' => array('style' => \true), 'span' => array('style' => \true), 'strong' => array('style' => \true), 'table' => array('width' => \true, 'cellpadding' => \true, 'cellspacing' => \true, 'border' => \true, 'role' => \true, 'style' => \true), 'tbody' => array(), 'td' => array('colspan' => \true, 'rowspan' => \true, 'align' => \true, 'style' => \true), 'th' => array('colspan' => \true, 'rowspan' => \true, 'align' => \true, 'style' => \true), 'thead' => array(), 'tr' => array('style' => \true), 'ul' => array('style' => \true));
        if (\function_exists('wp_kses')) {
            return \wp_kses($html, $allowed_html);
        }
        // Fallback sanitizer only: prefer esc_html/esc_attr/wp_kses in runtime paths where available.
        $without_scripts = (string) \preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', '', $html);
        $without_handlers = (string) \preg_replace('/\son[a-z]+\s*=\s*(?:(["\']).*?\1|[^\s>]+)/iu', '', $without_scripts);
        $without_js_urls = (string) \preg_replace('/\b(href|src)\s*=\s*(?:(["\'])\s*javascript:[^"\']*\2|javascript:[^\s>]+)/i', '$1="#"', $without_handlers);
        return \strip_tags($without_js_urls, '<a><br><div><em><h1><h2><h3><img><li><ol><p><span><strong><table><tbody><td><th><thead><tr><ul>');
    }
}
