<?php

/**
 * Calls the Amelia middleware makes on behalf of this site.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Connect;

defined( 'ABSPATH' ) || exit;

/**
 * Posts to the middleware with this site's credentials and registers them again on 401.
 */
class MiddlewareClient
{
    /**
     * @var MiddlewareSite
     */
    private \AmeliaStay\Infrastructure\Payment\Connect\MiddlewareSite $site;
    /**
     * Constructor.
     *
     * @param MiddlewareSite $site This site's identity at the middleware.
     */
    public function __construct(\AmeliaStay\Infrastructure\Payment\Connect\MiddlewareSite $site)
    {
        $this->site = $site;
    }
    /**
     * This site's identity at the middleware the client calls.
     */
    public function site(): \AmeliaStay\Infrastructure\Payment\Connect\MiddlewareSite
    {
        return $this->site;
    }
    /**
     * POST form fields to a middleware path.
     *
     * @param string               $path   Path after the middleware base URL, e.g. `square/decrypt`.
     * @param array<string,string> $fields Form fields.
     * @return array{status: int, body: array<string,mixed>|null} Status 0 when the middleware could not be reached.
     */
    public function post(string $path, array $fields): array
    {
        $response = $this->send($path, $fields, $this->site->credentials());
        if (401 === (int) \wp_remote_retrieve_response_code($response)) {
            $this->site->forget();
            $response = $this->send($path, $fields, $this->site->credentials(\true));
        }
        $body = \json_decode((string) \wp_remote_retrieve_body($response), \true);
        return array('status' => (int) \wp_remote_retrieve_response_code($response), 'body' => \is_array($body) ? $body : null);
    }
    /**
     * One request.
     *
     * @param string                                 $path   Middleware path.
     * @param array<string,string>                   $fields Form fields.
     * @param array{id: string, secret: string}|null $site   Site credentials, when registered.
     * @return array<string,mixed>|\WP_Error
     */
    private function send(string $path, array $fields, ?array $site)
    {
        return \wp_remote_post($this->site->url() . $path, array('timeout' => 20, 'redirection' => 0, 'headers' => null === $site ? array() : array('X-Amelia-Site' => \AmeliaStay\Infrastructure\Payment\Connect\MiddlewareSite::header($site)), 'body' => $fields));
    }
}
