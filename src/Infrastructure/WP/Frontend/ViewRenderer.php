<?php

/**
 * Server-rendered guest templates.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * Renders a PHP template from `View/` into a string.
 *
 * The template sees exactly one variable, `$ameliastay_view`, and escapes everything it prints.
 */
final class ViewRenderer
{
    /**
     * Directory that holds the templates.
     *
     * @var string
     */
    private string $view_dir;
    /**
     * Template being included; kept out of the template's variable scope.
     *
     * @var string
     */
    private static string $template = '';
    /**
     * Constructor.
     *
     * @param string|null $view_dir Template directory; defaults to `View/` next to this class.
     */
    public function __construct(?string $view_dir = null)
    {
        $this->view_dir = $view_dir ?? __DIR__ . '/View';
    }
    /**
     * Render a template and return its HTML.
     *
     * @param string               $name Template name without `.php` (lowercase letters, digits and hyphens).
     * @param array<string, mixed> $view Data the template reads.
     * @return string Rendered HTML, or an empty string when the template does not exist.
     */
    public function render(string $name, array $view): string
    {
        $file = $this->view_dir . '/' . $name . '.php';
        if (1 !== \preg_match('/^[a-z0-9-]+$/', $name) || !\is_readable($file)) {
            return '';
        }
        \ob_start();
        try {
            self::include_template($file, $view);
        } finally {
            $html = (string) \ob_get_clean();
        }
        return $html;
    }
    /**
     * Include the template in a scope that holds only `$ameliastay_view`.
     *
     * @param string               $file Template path.
     * @param array<string, mixed> $ameliastay_view Template data.
     */
    private static function include_template(string $file, array $ameliastay_view): void
    {
        /**
         * Filters the data passed to a guest template.
         *
         * @param array<string, mixed> $view Template data.
         * @param string               $name Template name.
         */
        $ameliastay_view = (array) \apply_filters('ameliastay_frontend_view_data', $ameliastay_view, \basename($file, '.php'));
        // Set right before the include so a nested render() from a filter cannot swap the file.
        self::$template = $file;
        unset($file);
        include self::$template;
    }
}
