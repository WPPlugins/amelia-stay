<?php

/**
 * One paragraph of the suggested privacy policy text.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Privacy;

defined( 'ABSPATH' ) || exit;

/**
 * Plain translated text; the guide escapes it and adds the markup.
 *
 * A suggested paragraph is copied into the site's privacy policy; a tutorial paragraph is
 * guidance for the site owner, which the Policy Guide leaves out of the copied text.
 */
final class PrivacyPolicyParagraph
{
    /**
     * @var string
     * @readonly
     */
    public string $text;
    /**
     * @var bool
     * @readonly
     */
    public bool $tutorial;
    /**
     * @var string
     * @readonly
     */
    public string $link_text;
    /**
     * @var string
     * @readonly
     */
    public string $link_url;
    /**
     * Constructor.
     *
     * @param string $text      Translated paragraph, without HTML.
     * @param bool   $tutorial  Whether the paragraph is guidance for the site owner.
     * @param string $link_text Translated text of a link after the paragraph, '' for none.
     * @param string $link_url  URL of that link, '' for none.
     */
    private function __construct(string $text, bool $tutorial, string $link_text, string $link_url)
    {
        $this->text = $text;
        $this->tutorial = $tutorial;
        $this->link_text = $link_text;
        $this->link_url = $link_url;
    }
    /**
     * Text the site owner copies into the privacy policy.
     *
     * @param string $text      Translated paragraph, without HTML.
     * @param string $link_text Translated link text, '' for none.
     * @param string $link_url  Link URL, '' for none.
     */
    public static function suggested(string $text, string $link_text = '', string $link_url = ''): self
    {
        return new self($text, \false, $link_text, $link_url);
    }
    /**
     * Guidance for the site owner, left out of the copied text.
     *
     * @param string $text Translated paragraph, without HTML.
     */
    public static function tutorial(string $text): self
    {
        return new self($text, \true, '', '');
    }
    /** Escaped paragraph markup. */
    public function html(): string
    {
        $content = \esc_html($this->text);
        if ('' !== $this->link_text && '' !== $this->link_url) {
            $content .= ' <a href="' . \esc_url($this->link_url) . '">' . \esc_html($this->link_text) . '</a>';
        }
        return $this->tutorial ? '<p class="privacy-policy-tutorial">' . $content . '</p>' : '<p>' . $content . '</p>';
    }
}
