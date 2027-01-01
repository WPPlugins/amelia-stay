<?php

/**
 * Input payload for guest creation and find-or-create.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Guest\Entity;

defined( 'ABSPATH' ) || exit;

/**
 * Plain data transfer object.
 */
final class GuestData
{
    /**
     * @var string
     */
    public string $first_name;
    /**
     * @var string
     */
    public string $last_name;
    /**
     * @var string
     */
    public string $email;
    /**
     * @var GuestExtras|null
     */
    public ?\AmeliaStay\Domain\Guest\Entity\GuestExtras $extras = null;
    /**
     * Constructor.
     *
     * @param string           $first_name First name.
     * @param string           $last_name  Last name.
     * @param string           $email      Email (normalized by repository/VO).
     * @param GuestExtras|null $extras     Optional contact and linkage fields.
     */
    public function __construct(string $first_name, string $last_name, string $email, ?\AmeliaStay\Domain\Guest\Entity\GuestExtras $extras = null)
    {
        $this->first_name = $first_name;
        $this->last_name = $last_name;
        $this->email = $email;
        $this->extras = $extras;
    }
}
