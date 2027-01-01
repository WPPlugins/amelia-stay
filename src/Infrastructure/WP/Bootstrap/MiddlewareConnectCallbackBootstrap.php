<?php

/**
 * The admin-ajax endpoint the Amelia middleware hands connected payment accounts to.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Bootstrap;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Infrastructure\Payment\Connect\ConnectEndpoint;
use AmeliaStay\Infrastructure\Payment\Connect\ConnectFlow;
use AmeliaStay\Infrastructure\Payment\Connect\ConnectOutcome;
use AmeliaStay\Infrastructure\Payment\Connect\ForwardedWebhookReceiver;
use AmeliaStay\Infrastructure\Payment\Connect\GatewayConnectServices;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use Throwable;
/**
 * Receives the end of a gateway's connect flow and sends the admin back to the Settings page.
 *
 * The middleware only delivers to `admin-ajax.php`, so this is an admin-ajax action and
 * not a REST route. It is open to logged-out requests on purpose: the middleware's page
 * POSTs cross-site, so neither a cookie nor a nonce can be relied on. The POST is
 * trusted only through the middleware's RSA signature over this site's admin-ajax URL,
 * the call, the token and a one-time handoff ID that an authorized user created
 * (ConnectFlow::complete). The unsigned error redirect only clears a handoff.
 *
 * Fields are read with filter_input() as raw strings: the signature covers the exact
 * token bytes, so they must not be altered by sanitizing.
 *
 * The middleware also forwards a provider's events to this action, on the call a gateway
 * names in its metadata (ForwardedWebhookReceiver). Those are answered with a status, not
 * a redirect. A site without that gateway answers the call like any unknown one, with 400.
 */
final class MiddlewareConnectCallbackBootstrap
{
    /**
     * Register the admin-ajax action for logged-in and logged-out requests.
     */
    public static function register_hooks(): void
    {
        \add_action('wp_ajax_' . ConnectEndpoint::AJAX_ACTION, array(self::class, 'handle'));
        \add_action('wp_ajax_nopriv_' . ConnectEndpoint::AJAX_ACTION, array(self::class, 'handle'));
    }
    /**
     * Finish or cancel the flow, then redirect to the Settings page.
     */
    public static function handle(): void
    {
        $name = self::query_field('call');
        $status = self::forwarded_webhook($name);
        if (null !== $status) {
            \wp_send_json(array('success' => 200 === $status), $status);
        }
        $call = self::call($name);
        if (null === $call) {
            \wp_die('', '', array('response' => 400));
        }
        \wp_safe_redirect(self::return_url(self::outcome($call['provider'], $call['flow'])));
        // The ajax die handler sends its own status; keep the redirect's.
        \wp_die('', '', array('response' => 302));
    }
    /**
     * Hand an event the middleware forwarded on this call to the gateway that receives it.
     *
     * @param string $name Middleware call.
     * @return int|null HTTP status to answer with; null when no registered gateway receives events on the call.
     */
    private static function forwarded_webhook(string $name): ?int
    {
        try {
            $services = ContainerFactory::get_container()->get(GatewayConnectServices::class);
            $receiver = $services instanceof GatewayConnectServices ? $services->webhook_receiver($name) : null;
            if (null === $receiver) {
                return null;
            }
            return $receiver->receive((string) \file_get_contents('php://input'), self::header('HTTP_X_AMELIA_TIMESTAMP'), self::header('HTTP_X_AMELIA_SIGNATURE'));
        } catch (Throwable $exception) {
            ContainerFactory::get_container()->get(LoggerInterface::class)->error('MiddlewareConnectCallbackBootstrap: the forwarded event failed.', array('exception_class' => get_class($exception), 'error' => $exception->getMessage()));
            return 500;
        }
    }
    /**
     * One request header as a raw string; empty when missing.
     *
     * @param string $key $_SERVER key of the header.
     */
    private static function header(string $key): string
    {
        // A timestamp and a base64 signature: sanitizing leaves both as they are.
        return isset($_SERVER[$key]) && \is_string($_SERVER[$key]) ? \sanitize_text_field(\wp_unslash($_SERVER[$key])) : '';
    }
    /**
     * Resolve a signed call without constructing unrelated connect services.
     *
     * @param string $name Middleware call.
     * @return array{call:string,provider:string,flow:class-string}|null
     */
    private static function call(string $name): ?array
    {
        $registry = ContainerFactory::get_container()->get(\AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry::class);
        foreach ($registry->all() as $descriptor) {
            $call = $descriptor->metadata->connect;
            if (null !== $call && $call['call'] === $name) {
                return $call;
            }
        }
        return null;
    }
    /**
     * Settings page URL the admin returns to.
     *
     * @param ConnectOutcome $outcome How the flow ended.
     */
    public static function return_url(ConnectOutcome $outcome): string
    {
        return \admin_url('admin.php?page=ameliastay-settings') . '#/payments?' . \http_build_query($outcome->query());
    }
    /**
     * Outcome of the delivered POST, or of the unsigned error redirect.
     *
     * @param string $provider Provider of the call.
     * @param string $flow     Class of the ConnectFlow that handles the call.
     */
    private static function outcome(string $provider, string $flow): ConnectOutcome
    {
        try {
            $service = ContainerFactory::get_container()->get($flow);
            if (!$service instanceof ConnectFlow) {
                return ConnectOutcome::failed($provider, null, 'connection_failed');
            }
            $signature = self::post_field('signature');
            if ('' !== $signature) {
                return $service->complete(self::post_field('access_token'), self::post_field('handoff'), $signature);
            }
            return $service->cancel(self::query_field('handoff'), self::query_field('error'));
        } catch (Throwable $exception) {
            ContainerFactory::get_container()->get(LoggerInterface::class)->error('MiddlewareConnectCallbackBootstrap: the connect callback failed.', array('provider' => $provider, 'exception_class' => get_class($exception), 'error' => $exception->getMessage()));
            return ConnectOutcome::failed($provider, null, 'connection_failed');
        }
    }
    /**
     * One query string field; empty when missing or not a string.
     *
     * @param string $field Field name.
     */
    private static function query_field(string $field): string
    {
        $value = \filter_input(\INPUT_GET, $field, \FILTER_UNSAFE_RAW);
        return \is_string($value) ? \sanitize_text_field($value) : '';
    }
    /**
     * One POST body field exactly as sent; empty when missing or not a string.
     *
     * The provider's server posts here, so there is no WordPress nonce: the fields count only with a
     * valid signature over them and a one-time handoff ID. Changing them first would break the signature.
     *
     * @param string $field Field name.
     */
    private static function post_field(string $field): string
    {
        $value = \filter_input(\INPUT_POST, $field, \FILTER_UNSAFE_RAW);
        return \is_string($value) ? $value : '';
    }
}
