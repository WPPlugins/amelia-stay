<?php

/**
 * Core identifiers and name for a guest.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Guest\Entity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Guest\ValueObject\Email;
use AmeliaStay\Domain\Guest\ValueObject\GuestName;
/**
 * Id, WP user link, and legal name + email.
 */
final class GuestIdentity
{
    /**
     * @var int|null
     */
    private ?int $id;
    /**
     * @var int|null
     */
    private ?int $wp_user_id;
    /**
     * @var GuestName
     */
    private GuestName $name;
    /**
     * @var Email
     */
    private Email $email;
    /**
     * Constructor.
     *
     * @param int|null  $id            Primary key when persisted.
     * @param int|null  $wp_user_id    Linked WP user.
     * @param GuestName $name          Name.
     * @param Email     $email         Email.
     */
    public function __construct(?int $id, ?int $wp_user_id, GuestName $name, Email $email)
    {
        $this->id = $id;
        $this->wp_user_id = $wp_user_id;
        $this->name = $name;
        $this->email = $email;
    }
    /**
     * Primary key when the guest row exists.
     *
     * @return int|null
     */
    public function get_id(): ?int
    {
        return $this->id;
    }
    /**
     * Linked WordPress user id when set.
     *
     * @return int|null
     */
    public function get_wp_user_id(): ?int
    {
        return $this->wp_user_id;
    }
    /**
     * Legal name value object.
     *
     * @return GuestName
     */
    public function get_name(): GuestName
    {
        return $this->name;
    }
    /**
     * Email value object.
     *
     * @return Email
     */
    public function get_email(): Email
    {
        return $this->email;
    }
    /**
     * Copy with a new primary key (after insert).
     *
     * @param int $id New id.
     */
    public function with_id(int $id): self
    {
        return new self($id, $this->wp_user_id, $this->name, $this->email);
    }
    /**
     * Copy with linked WP user id.
     *
     * @param int|null $wp_user_id User id or null.
     */
    public function with_wp_user_id(?int $wp_user_id): self
    {
        return new self($this->id, $wp_user_id, $this->name, $this->email);
    }
    /**
     * Copy with a new name.
     *
     * @param GuestName $name Name.
     */
    public function with_name(GuestName $name): self
    {
        return new self($this->id, $this->wp_user_id, $name, $this->email);
    }
    /**
     * Copy with a new email.
     *
     * @param Email $email Email.
     */
    public function with_email(Email $email): self
    {
        return new self($this->id, $this->wp_user_id, $this->name, $email);
    }
}
