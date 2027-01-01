<?php

/**
 * Ability: `ameliastay/get-transactions-summary`.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Abilities\Finance;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Mcp\Service\DefaultPropertyResolver;
use AmeliaStay\Domain\Payment\ReadModel\TransactionCriteria;
use AmeliaStay\Infrastructure\Persistence\Payment\TransactionReader;
use AmeliaStay\Infrastructure\WP\Abilities\AbilityCategoryRegistrar;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityInputReader;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbstractAbility;
use AmeliaStay\Infrastructure\WP\Abilities\Support\MoneyOutputFormatter;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use WP_Error;
/**
 * Read-only financial ledger summary (collected, refunded, pending) plus recent paged transactions.
 */
final class GetTransactionsSummaryAbility extends AbstractAbility
{
    /**
     * @var DefaultPropertyResolver
     * @readonly
     */
    private DefaultPropertyResolver $property_resolver;
    /**
     * @var TransactionReader
     * @readonly
     */
    private TransactionReader $reader;
    /**
     * Constructor.
     *
     * @param DefaultPropertyResolver $property_resolver Property resolver.
     * @param TransactionReader       $reader            Shared transaction ledger reader.
     * @param LoggerInterface|null    $logger            Optional logger.
     */
    public function __construct(DefaultPropertyResolver $property_resolver, TransactionReader $reader, ?LoggerInterface $logger = null)
    {
        $this->property_resolver = $property_resolver;
        $this->reader = $reader;
        parent::__construct($logger);
    }
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return 'ameliastay/get-transactions-summary';
    }
    /**
     * {@inheritDoc}
     */
    protected function label(): string
    {
        return \__('Get Transactions Summary', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function description(): string
    {
        return \__('Returns collected, refunded, and pending payment totals for a property over an optional local date window, along with matching ledger rows.', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function category(): string
    {
        return AbilityCategoryRegistrar::FINANCE;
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
        return array(Capabilities::MANAGE_FINANCE);
    }
    /**
     * {@inheritDoc}
     */
    protected function input_schema(): array
    {
        return self::object_input_schema(array('property_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Property ID. Optional when only one active property exists.', 'amelia-stay')), 'date_from' => array('type' => 'string', 'description' => \__('Optional inclusive property-local start date (YYYY-MM-DD).', 'amelia-stay')), 'date_to' => array('type' => 'string', 'description' => \__('Optional inclusive property-local end date (YYYY-MM-DD).', 'amelia-stay')), 'type' => array('type' => 'string', 'enum' => TransactionCriteria::TYPES), 'method' => array('type' => 'string', 'enum' => TransactionCriteria::METHODS), 'status' => array('type' => 'string', 'enum' => TransactionCriteria::STATUSES), 'search' => array('type' => 'string', 'description' => \__('Optional booking number, guest name, or gateway reference filter.', 'amelia-stay')), 'page' => array('type' => 'integer', 'minimum' => 1, 'default' => 1), 'per_page' => array('type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 20)));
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
        $property_data = $this->property_resolver->resolve($property_id)->to_api_array();
        $resolved_id = (int) ($property_data['id'] ?? 0);
        $currency = (string) ($property_data['base_currency'] ?? $property_data['currency'] ?? 'USD');
        $timezone = (string) ($property_data['timezone'] ?? 'UTC');
        $paging = AbilityInputReader::pagination($input, 20, 100);
        $type_filter = AbilityInputReader::optional_string($input, 'type');
        $method_filter = AbilityInputReader::optional_string($input, 'method');
        $status_filter = AbilityInputReader::optional_string($input, 'status');
        $criteria = new TransactionCriteria($resolved_id, $timezone, array('date_from' => AbilityInputReader::optional_string($input, 'date_from') ?? '', 'date_to' => AbilityInputReader::optional_string($input, 'date_to') ?? '', 'types' => null !== $type_filter ? array($type_filter) : array(), 'methods' => null !== $method_filter ? array($method_filter) : array(), 'statuses' => null !== $status_filter ? array($status_filter) : array(), 'search' => AbilityInputReader::optional_string($input, 'search') ?? ''));
        $summary = $this->reader->summary($criteria, $currency);
        $page = $this->reader->page($criteria, $paging['page'], $paging['per_page']);
        return array('property_id' => $resolved_id, 'currency' => $currency, 'timezone' => $timezone, 'collected' => MoneyOutputFormatter::format($summary['collected_cents'], $currency), 'refunded' => MoneyOutputFormatter::format($summary['refunded_cents'], $currency), 'pending' => MoneyOutputFormatter::format($summary['pending_cents'], $currency), 'excluded_currencies' => $summary['excluded_currencies'], 'transactions' => $page['items'], 'pagination' => array('total' => $page['total'], 'page' => $page['page'], 'per_page' => $page['per_page']));
    }
}
