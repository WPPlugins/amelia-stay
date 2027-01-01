<?php

/**
 * Long and short description pair for an accommodation type.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\AccommodationType\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AccommodationType\Service\AccommodationTypeValidation;
/**
 * Holds validated optional description fields.
 */
final class AccommodationTypeDescriptions
{
    /**
     * Long description.
     *
     * @var string|null
     */
    private ?string $description;
    /**
     * Short teaser.
     *
     * @var string|null
     */
    private ?string $short_description;
    /**
     * Constructor.
     *
     * @param string|null $description       Long description.
     * @param string|null $short_description Short description.
     */
    public function __construct(?string $description, ?string $short_description)
    {
        $this->description = $description;
        $this->short_description = $short_description;
    }
    /**
     * Build from raw request/database values.
     *
     * @param mixed $description       Raw long description.
     * @param mixed $short_description Raw short description.
     *
     * @return self
     */
    public static function from_raw($description, $short_description): self
    {
        return new self(AccommodationTypeValidation::normalize_description($description), AccommodationTypeValidation::normalize_short_description($short_description));
    }
    /**
     * Long description.
     */
    public function description(): ?string
    {
        return $this->description;
    }
    /**
     * Short description.
     */
    public function short_description(): ?string
    {
        return $this->short_description;
    }
    /**
     * Apply PATCH-style changes for provided keys.
     *
     * @param array<string, mixed> $data Partial payload.
     *
     * @return self
     */
    public function apply_patch(array $data): self
    {
        $description = $this->description;
        $short_description = $this->short_description;
        if (\array_key_exists('description', $data)) {
            $description = AccommodationTypeValidation::normalize_description($data['description']);
        }
        if (\array_key_exists('short_description', $data)) {
            $short_description = AccommodationTypeValidation::normalize_short_description($data['short_description']);
        }
        return new self($description, $short_description);
    }
}
