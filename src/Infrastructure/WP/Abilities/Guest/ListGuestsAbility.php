<?php

/**
 * Ability: `ameliastay/list-guests`.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Abilities\Guest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Guest\ReadModel\GuestStats;
use AmeliaStay\Domain\Guest\Repository\GuestRepositoryInterface;
use AmeliaStay\Domain\Guest\Repository\GuestSearchCriteria;
use AmeliaStay\Domain\Guest\Repository\GuestSearchFilters;
use AmeliaStay\Infrastructure\WP\Abilities\AbilityCategoryRegistrar;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityInputReader;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbstractAbility;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\Guest\Support\GuestControllerHelper;
use AmeliaStay\Infrastructure\WP\Rest\Guest\Support\GuestRestResourceMapper;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use WP_Error;
/**
 * Searches portfolio-scoped guest profiles with optional property-scoped stay statistics.
 */
final class ListGuestsAbility extends AbstractAbility
{
    /**
     * @var GuestRepositoryInterface
     * @readonly
     */
    private GuestRepositoryInterface $guests;
    /**
     * Constructor.
     *
     * @param GuestRepositoryInterface $guests Guest repository.
     * @param LoggerInterface|null     $logger Optional logger.
     */
    public function __construct(GuestRepositoryInterface $guests, ?LoggerInterface $logger = null)
    {
        $this->guests = $guests;
        parent::__construct($logger);
    }
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return 'ameliastay/list-guests';
    }
    /**
     * {@inheritDoc}
     */
    protected function label(): string
    {
        return \__('List Guests', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function description(): string
    {
        return \__('Searches portfolio-wide guest profiles by name or email, with optional property-scoped stay statistics and repeat-guest filtering.', 'amelia-stay');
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
        return array('readonly' => \true, 'destructive' => \false, 'idempotent' => \true);
    }
    /**
     * {@inheritDoc}
     */
    protected function required_capabilities(): array
    {
        return array(Capabilities::MANAGE_GUESTS, Capabilities::MANAGE_BOOKINGS);
    }
    /**
     * {@inheritDoc}
     */
    protected function input_schema(): array
    {
        return self::object_input_schema(array('search' => array('type' => 'string', 'description' => \__('Optional name or email search query.', 'amelia-stay')), 'property_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Optional property ID to scope guest booking stats and stay filters.', 'amelia-stay')), 'is_repeat' => array('type' => 'boolean', 'description' => \__('Optional filter for repeat vs first-time guests.', 'amelia-stay')), 'page' => array('type' => 'integer', 'minimum' => 1, 'default' => 1), 'per_page' => array('type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 25)));
    }
    /**
     * Execute the ability with normalized input.
     *
     * @param array<string, mixed> $input Normalized input.
     *
     * @return mixed
     */
    protected function handle(array $input)
    {
        $property_id = AbilityInputReader::optional_positive_int($input, 'property_id');
        if ($property_id instanceof WP_Error) {
            return $property_id;
        }
        $paging = AbilityInputReader::pagination($input, 25, 100);
        $is_repeat = \array_key_exists('is_repeat', $input) && \is_bool($input['is_repeat']) ? $input['is_repeat'] : null;
        $criteria = new GuestSearchCriteria($property_id, AbilityInputReader::optional_string($input, 'search'), new GuestSearchFilters(null, null, $is_repeat), $paging['page'], $paging['per_page']);
        $result = $this->guests->search($criteria);
        $list = $result->guests->all();
        $stats = $this->guests->get_stats_for_guest_ids(GuestControllerHelper::guest_ids($list), $property_id);
        $rows = array();
        foreach ($list as $guest) {
            $row = GuestRestResourceMapper::guest_row($guest);
            $guest_id = (int) $guest->get_id();
            if (isset($stats[$guest_id])) {
                $row['stats'] = $this->format_stats($stats[$guest_id]);
            }
            $rows[] = $row;
        }
        $total_pages = (int) \ceil($result->total / $result->per_page);
        return array('guests' => $rows, 'pagination' => array('total' => $result->total, 'page' => $result->page, 'per_page' => $result->per_page, 'total_pages' => 0 < $total_pages ? $total_pages : 1));
    }
    /**
     * Format derived guest stay statistics.
     *
     * @param GuestStats $stats Derived guest stats.
     *
     * @return array<string, mixed>
     */
    private function format_stats(GuestStats $stats): array
    {
        return array('property_id' => $stats->property_id, 'total_stays' => $stats->total_stays, 'total_nights' => $stats->total_nights, 'total_revenue_cents' => $stats->total_revenue_cents, 'is_repeat' => $stats->is_repeat, 'first_stay_date' => $stats->first_stay_date, 'last_stay_date' => $stats->last_stay_date, 'cancelled_bookings' => $stats->cancelled_bookings);
    }
}
