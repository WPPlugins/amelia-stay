<?php

/**
 * Takes a permission decision once per REST request.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Middleware;

defined( 'ABSPATH' ) || exit;

use WP_Error;
use WP_REST_Request;
/**
 * WordPress asks a route's permission callback a second time after dispatch, to build the
 * Allow header (rest_send_allow_header). A rate limit that lives in the permission callback
 * would count that second question and spend two requests of the visitor's budget on every
 * HTTP call, which halves the limit. The decision for a request is therefore taken once and
 * repeated when the same request is asked about again.
 *
 * One instance belongs to one registered route, so its decisions live as long as that
 * registration: one PHP request. SplObjectStorage rather than WeakMap, because the code
 * must also run on PHP 7.4 after the Rector build.
 */
final class OncePerRequest
{
    /**
     * Decisions by request.
     *
     * @var \SplObjectStorage<WP_REST_Request, true|WP_Error>
     */
    private \SplObjectStorage $decisions;
    /** Start without decisions. */
    public function __construct()
    {
        $this->decisions = new \SplObjectStorage();
    }
    /**
     * Decision for a request.
     *
     * @param mixed    $request What WordPress passed to the permission callback; decided anew each time when it is not a request.
     * @param callable $decide  Takes the decision: returns true or a WP_Error.
     *
     * @return true|WP_Error
     */
    public function decide($request, callable $decide)
    {
        if (!$request instanceof WP_REST_Request) {
            return $decide();
        }
        if (!$this->decisions->contains($request)) {
            $this->decisions->attach($request, $decide());
        }
        return $this->decisions[$request];
    }
}
