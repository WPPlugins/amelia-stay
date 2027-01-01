<?php

/**
 * Guest and editor notices for public booking targets.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Frontend;

defined( 'ABSPATH' ) || exit;

/** Translated copy; callers escape it at the HTML boundary. */
final class BookingFormNotices
{
    /**
     * Guest-safe explanation of an unavailable target.
     *
     * @param BookingFormTarget $target Resolved target.
     */
    public function guest(\AmeliaStay\Infrastructure\WP\Frontend\BookingFormTarget $target): string
    {
        return \in_array($target->reason(), array(\AmeliaStay\Infrastructure\WP\Frontend\BookingFormTarget::TYPE_UNAVAILABLE, \AmeliaStay\Infrastructure\WP\Frontend\BookingFormTarget::TYPE_UNPRICED), \true) ? \__('This accommodation cannot be booked online right now. Please contact us to book your stay.', 'amelia-stay') : \__('Online booking is not available right now. Please contact us to book your stay.', 'amelia-stay');
    }
    /**
     * Configuration guidance is visible only to editors.
     *
     * @param BookingFormTarget $target Resolved target.
     */
    public function editor(\AmeliaStay\Infrastructure\WP\Frontend\BookingFormTarget $target): string
    {
        if (!\current_user_can('edit_posts')) {
            return '';
        }
        $messages = array();
        if (null !== $target->ignored_rate_plan_id()) {
            $messages[] = $this->ignored_rate_plan($target->ignored_rate_plan_id());
        }
        if (array() !== $target->unpriced_ids) {
            /* translators: %s: comma-separated accommodation type IDs. */
            $messages[] = sprintf(\__('Amelia Stay: accommodation types with these IDs have no nightly prices on a public rate plan and are hidden from visitors: %s. Set their prices in Pricing → Rate plans.', 'amelia-stay'), \implode(', ', $target->unpriced_ids));
        }
        switch ($target->reason()) {
            case \AmeliaStay\Infrastructure\WP\Frontend\BookingFormTarget::NO_PRICED_TYPES:
                $message = $this->no_priced_types($target->subject_id());
                break;
            case \AmeliaStay\Infrastructure\WP\Frontend\BookingFormTarget::NO_ACTIVE_PROPERTY:
                $message = \__('Amelia Stay: there is no active property, so visitors see the message below. Activate a property in Amelia Stay → Properties.', 'amelia-stay');
                break;
            case \AmeliaStay\Infrastructure\WP\Frontend\BookingFormTarget::PROPERTY_UNAVAILABLE:
                $message = $this->unavailable_property($target->subject_id());
                break;
            case \AmeliaStay\Infrastructure\WP\Frontend\BookingFormTarget::TYPE_UNAVAILABLE:
                $message = $this->unavailable_type($target->subject_id());
                break;
            default:
                $message = '';
                break;
        }
        $messages[] = $message;
        $message = \implode(' ', \array_filter($messages));
        return '' === $message ? '' : $this->prefix($message);
    }
    /** Duplicate form guidance, emitted only for editors. */
    public function duplicate(): string
    {
        return \current_user_can('edit_posts') ? $this->prefix(\__('Amelia Stay: only one booking form is shown per page. Remove the extra [ameliastay_booking] or [ameliastay_accommodation] shortcode.', 'amelia-stay')) : '';
    }
    /**
     * Explain why a property with no publicly priced type shows guests the fallback message.
     *
     * A method of its own, like the other placeholder messages: Rector turns the `match` above
     * into a `switch` for PHP 7.4 and drops a comment placed above an arm, so the translators
     * comment of a `match` arm would not reach the release ZIP.
     *
     * @param int $id Property ID.
     */
    private function no_priced_types(int $id): string
    {
        /* translators: %d: property ID. */
        return sprintf(\__('Amelia Stay: no accommodation type of property %d has nightly prices on a public rate plan, so visitors see the message below.', 'amelia-stay'), $id);
    }
    /**
     * Distinguish malformed property attributes from unavailable IDs.
     *
     * @param int $id Parsed property ID.
     */
    private function unavailable_property(int $id): string
    {
        if (0 === $id) {
            return \__('Amelia Stay: the property attribute must be a property ID (digits only).', 'amelia-stay');
        }
        /* translators: %d: property ID. */
        return sprintf(\__('Amelia Stay: property %d does not exist or is not active.', 'amelia-stay'), $id);
    }
    /**
     * Distinguish malformed type attributes from unavailable IDs.
     *
     * @param int $id Parsed accommodation type ID.
     */
    private function unavailable_type(int $id): string
    {
        if (0 === $id) {
            return \__('Amelia Stay: the type attribute must contain valid accommodation type IDs (digits only). Use exactly one ID with [ameliastay_accommodation].', 'amelia-stay');
        }
        /* translators: %d: accommodation type ID. */
        return sprintf(\__('Amelia Stay: accommodation type %d does not exist, is not active, or belongs to another property.', 'amelia-stay'), $id);
    }
    /**
     * Explain why guests choose a rate instead of using the attribute.
     *
     * @param int $id Parsed rate plan ID.
     */
    private function ignored_rate_plan(int $id): string
    {
        if (0 === $id) {
            return \__('Amelia Stay: the rate_plan attribute must be a rate plan ID (digits only), so guests choose the rate themselves.', 'amelia-stay');
        }
        /* translators: %d: rate plan ID. */
        return sprintf(\__('Amelia Stay: rate plan %d cannot be booked online, so guests choose the rate themselves.', 'amelia-stay'), $id);
    }
    /**
     * Distinguish configuration guidance from guest-facing copy.
     *
     * @param string $message Editor guidance.
     */
    private function prefix(string $message): string
    {
        return \__('Only editors see this message.', 'amelia-stay') . ' ' . $message;
    }
}
