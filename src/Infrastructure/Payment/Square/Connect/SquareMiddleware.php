<?php

/**
 * The Amelia middleware that serves each Square environment.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Square\Connect;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PaymentException;
use AmeliaStay\Infrastructure\Payment\Connect\ConnectEndpoint;
use AmeliaStay\Infrastructure\Payment\Connect\MiddlewareClient;
/**
 * Square has no test mode at the middleware: each middleware deployment talks to one Square
 * environment. The development middleware connects sandbox sellers and the production
 * middleware real ones, so a connection always goes back to the middleware that issued it.
 *
 * Each installation offers one environment: a development install points both at the
 * development middleware (sandbox only), and a production build has no sandbox middleware
 * (live only), because a Square sandbox seller is opened from the Square developer dashboard,
 * which a hotel owner does not use.
 */
class SquareMiddleware
{
    /**
     * @var MiddlewareClient|null
     */
    private ?MiddlewareClient $sandbox;
    /**
     * @var MiddlewareClient
     */
    private MiddlewareClient $live;
    /**
     * Constructor.
     *
     * @param MiddlewareClient|null $sandbox Middleware that connects sandbox sellers; null when none.
     * @param MiddlewareClient      $live    Middleware that connects production sellers.
     */
    public function __construct(?MiddlewareClient $sandbox, MiddlewareClient $live)
    {
        $this->sandbox = $sandbox;
        $this->live = $live;
    }
    /**
     * Client of the middleware for an environment.
     *
     * @param bool $test_mode Sandbox.
     *
     * @throws PaymentException When this installation has no sandbox middleware.
     */
    public function client(bool $test_mode): MiddlewareClient
    {
        if (!$test_mode) {
            return $this->live;
        }
        if (null === $this->sandbox) {
            throw new PaymentException(\esc_html__('This installation can only connect live Square accounts.', 'amelia-stay'), 'ameliastay_square_sandbox_unavailable', 422);
        }
        return $this->sandbox;
    }
    /**
     * Whether sandbox sellers can be connected (development installs).
     */
    public function sandbox_available(): bool
    {
        return null !== $this->sandbox;
    }
    /**
     * Whether production sellers can be connected.
     *
     * A development install points both environments at the development middleware, which
     * only issues sandbox tokens.
     */
    public function live_available(): bool
    {
        return null === $this->sandbox || $this->sandbox->site()->url() !== $this->live->site()->url();
    }
    /**
     * Refuse to start the connect of a production seller this installation could not finish safely.
     *
     * The middleware posts the seller's access token to this site, so without HTTPS a production
     * token would travel unencrypted. Sandbox tokens take no real payments and may.
     *
     * @throws PaymentException When only sandbox sellers can be connected or the site has no HTTPS.
     */
    public function assert_live_connect(): void
    {
        if (!$this->live_available()) {
            throw new PaymentException(\esc_html__('This installation can only connect Square test accounts.', 'amelia-stay'), 'ameliastay_square_live_unavailable', 422);
        }
        if (!ConnectEndpoint::uses_https()) {
            throw new PaymentException(\esc_html__('Square needs a secure site address. Turn on HTTPS for this site, then connect again.', 'amelia-stay'), 'ameliastay_square_https_required', 422);
        }
    }
}
