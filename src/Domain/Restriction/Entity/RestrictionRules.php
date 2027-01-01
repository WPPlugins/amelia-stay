<?php

/**
 * LOS and calendar flags for a restriction row.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Restriction\Entity;

defined( 'ABSPATH' ) || exit;

/**
 * Immutable rule slice (min/max LOS, CTA, CTD, stop-sell).
 */
final class RestrictionRules
{
    /**
     * @var int|null
     */
    private ?int $min_los;
    /**
     * @var int|null
     */
    private ?int $max_los;
    /**
     * @var bool
     */
    private bool $cta;
    /**
     * @var bool
     */
    private bool $ctd;
    /**
     * @var bool
     */
    private bool $stop_sell;
    /**
     * Builds rule flags for a restriction row.
     *
     * @param int|null $min_los   Minimum nights on arrival; null = off.
     * @param int|null $max_los   Maximum nights on arrival; null = off.
     * @param bool     $cta       Closed to arrival.
     * @param bool     $ctd       Closed to departure.
     * @param bool     $stop_sell Stop sell.
     */
    public function __construct(?int $min_los, ?int $max_los, bool $cta, bool $ctd, bool $stop_sell)
    {
        $this->min_los = $min_los;
        $this->max_los = $max_los;
        $this->cta = $cta;
        $this->ctd = $ctd;
        $this->stop_sell = $stop_sell;
    }
    /**
     * Factory from explicit LOS and boolean flags.
     *
     * @param int|null $min_los   Min LOS or null.
     * @param int|null $max_los   Max LOS or null.
     * @param bool     $cta       CTA.
     * @param bool     $ctd       CTD.
     * @param bool     $stop_sell Stop-sell.
     */
    public static function from_flags(?int $min_los, ?int $max_los, bool $cta, bool $ctd, bool $stop_sell): self
    {
        return new self($min_los, $max_los, $cta, $ctd, $stop_sell);
    }
    /**
     * Build from a normalized persistence row fragment.
     *
     * @param array<string, mixed> $row Normalized persistence row fragment.
     */
    public static function from_persistence_row(array $row): self
    {
        return new self(self::optional_int_key($row, 'min_los'), self::optional_int_key($row, 'max_los'), !empty($row['cta']), !empty($row['ctd']), !empty($row['stop_sell']));
    }
    /**
     * Optional integer column or null when absent/empty.
     *
     * @param array<string, mixed> $row Row.
     * @param string               $key Key.
     */
    private static function optional_int_key(array $row, string $key): ?int
    {
        if (!isset($row[$key]) || '' === $row[$key]) {
            return null;
        }
        return (int) $row[$key];
    }
    /**
     * Minimum LOS on arrival when set.
     *
     * @return int|null Minimum LOS or null.
     */
    public function get_min_los(): ?int
    {
        return $this->min_los;
    }
    /**
     * Maximum LOS on arrival when set.
     *
     * @return int|null Maximum LOS or null.
     */
    public function get_max_los(): ?int
    {
        return $this->max_los;
    }
    /**
     * Closed-to-arrival flag.
     *
     * @return bool CTA flag.
     */
    public function is_cta(): bool
    {
        return $this->cta;
    }
    /**
     * Closed-to-departure flag.
     *
     * @return bool CTD flag.
     */
    public function is_ctd(): bool
    {
        return $this->ctd;
    }
    /**
     * Stop-sell flag.
     *
     * @return bool Stop-sell flag.
     */
    public function is_stop_sell(): bool
    {
        return $this->stop_sell;
    }
}
