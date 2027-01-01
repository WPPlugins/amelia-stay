<?php

/**
 * Ability: `ameliastay/create-guest`.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Abilities\Guest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\GuestException;
use AmeliaStay\Domain\Guest\Entity\Guest;
use AmeliaStay\Domain\Guest\Repository\GuestRepositoryInterface;
use AmeliaStay\Infrastructure\WP\Abilities\AbilityCategoryRegistrar;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityInputReader;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbstractAbility;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\Guest\Support\GuestControllerHelper;
use AmeliaStay\Infrastructure\WP\Rest\Guest\Support\GuestPayloadBuilder;
use AmeliaStay\Infrastructure\WP\Rest\Guest\Support\GuestRestResourceMapper;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use WP_Error;
/**
 * Creates a portfolio-scoped guest profile with email deduplication check.
 */
final class CreateGuestAbility extends AbstractAbility
{
    /**
     * @var GuestRepositoryInterface
     * @readonly
     */
    private GuestRepositoryInterface $guests;
    /**
     * @var GuestPayloadBuilder
     * @readonly
     */
    private GuestPayloadBuilder $payload_builder;
    /**
     * Constructor.
     *
     * @param GuestRepositoryInterface $guests          Guest repository.
     * @param GuestPayloadBuilder      $payload_builder Shared guest payload validator.
     * @param LoggerInterface|null     $logger          Optional logger.
     */
    public function __construct(GuestRepositoryInterface $guests, GuestPayloadBuilder $payload_builder, ?LoggerInterface $logger = null)
    {
        $this->guests = $guests;
        $this->payload_builder = $payload_builder;
        parent::__construct($logger);
    }
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return 'ameliastay/create-guest';
    }
    /**
     * {@inheritDoc}
     */
    protected function label(): string
    {
        return \__('Create Guest', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function description(): string
    {
        return \__('Creates a new portfolio-wide guest profile. Guest records are shared across all properties; email addresses must be unique.', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function category(): string
    {
        return AbilityCategoryRegistrar::GUESTS;
    }
    /**
     * {@inheritDoc}
     */
    protected function annotations(): array
    {
        return array('readonly' => \false, 'destructive' => \false, 'idempotent' => \false);
    }
    /**
     * {@inheritDoc}
     */
    protected function required_capabilities(): array
    {
        return array(Capabilities::MANAGE_GUESTS);
    }
    /**
     * {@inheritDoc}
     */
    protected function input_schema(): array
    {
        return self::object_input_schema(array('first_name' => array('type' => 'string', 'description' => \__('Guest given name.', 'amelia-stay')), 'last_name' => array('type' => 'string', 'description' => \__('Guest family name.', 'amelia-stay')), 'email' => array('type' => 'string', 'description' => \__('Guest email address (unique across portfolio).', 'amelia-stay')), 'phone' => array('type' => 'string'), 'city' => array('type' => 'string'), 'postal_code' => array('type' => 'string'), 'residence_country_code' => array('type' => 'string', 'description' => \__('Optional ISO 3166-1 alpha-2 country code (e.g. US, DE, RS).', 'amelia-stay')), 'nationality_code' => array('type' => 'string', 'description' => \__('Optional ISO 3166-1 alpha-2 nationality code.', 'amelia-stay')), 'notes' => array('type' => 'string')), array('first_name', 'last_name', 'email'));
    }
    /**
     * Execute the ability with normalized input.
     *
     * @param array<string, mixed> $input Normalized input.
     *
     * @return mixed
     *
     * @throws GuestException When email already exists or guest data is invalid.
     */
    protected function handle(array $input)
    {
        $first = AbilityInputReader::require_non_empty_string($input, 'first_name');
        if ($first instanceof WP_Error) {
            return $first;
        }
        $last = AbilityInputReader::require_non_empty_string($input, 'last_name');
        if ($last instanceof WP_Error) {
            return $last;
        }
        $email = AbilityInputReader::require_non_empty_string($input, 'email');
        if ($email instanceof WP_Error) {
            return $email;
        }
        $data = $this->payload_builder->build_create_data($input);
        $existing = $this->guests->find_by_email($data->email);
        if (null !== $existing) {
            throw GuestException::email_exists();
        }
        $guest = Guest::create($data);
        $wp_user = GuestControllerHelper::resolve_wp_user_for_email($data->email, null !== $data->extras ? $data->extras->wp_user_id : null);
        if (null !== $wp_user) {
            $guest = $guest->with_wp_user_id($wp_user);
        }
        $saved = $this->guests->save($guest);
        return array('guest' => GuestRestResourceMapper::guest_row($saved));
    }
}
