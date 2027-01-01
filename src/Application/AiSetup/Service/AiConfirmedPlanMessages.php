<?php

/**
 * User-facing refusals of the confirmed plan guard.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\AiSetup\Service;

defined( 'ABSPATH' ) || exit;

/**
 * The guard's refusals in the site's language. Translated in Infrastructure (where WordPress is)
 * and handed in, so the guard itself stays free of WordPress.
 */
final class AiConfirmedPlanMessages
{
    /**
     * @var string
     * @readonly
     */
    public string $apply_in_progress;
    /**
     * @var string
     * @readonly
     */
    public string $already_set_up;
    /**
     * Constructor.
     *
     * @param string $apply_in_progress Another apply holds the lock.
     * @param string $already_set_up    The plan was applied: an applied setup is not edited here.
     */
    public function __construct(string $apply_in_progress, string $already_set_up)
    {
        $this->apply_in_progress = $apply_in_progress;
        $this->already_set_up = $already_set_up;
    }
}
