<?php

/**
 * The site's booking page, as the setup sees it.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Setup\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * The WordPress page that holds the booking form: its id, status (`draft`, `publish` or another
 * post status) and the links the setup shows (the public one, a preview and the editor).
 */
final class BookingPage
{
    /**
     * @var int
     * @readonly
     */
    public int $id;
    /**
     * @var string
     * @readonly
     */
    public string $status;
    /**
     * @var string
     * @readonly
     */
    public string $url;
    /**
     * @var string
     * @readonly
     */
    public string $preview_url;
    /**
     * @var string
     * @readonly
     */
    public string $edit_url;
    /**
     * @var int|null
     * @readonly
     */
    public ?int $property_id = null;
    /**
     * @var bool
     * @readonly
     */
    public bool $adopted = \false;
    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING = 'pending';
    public const STATUS_PUBLISH = 'publish';
    /**
     * Constructor.
     *
     * @param int      $id          Page id.
     * @param string   $status      Post status.
     * @param string   $url         Public URL.
     * @param string   $preview_url Preview URL (works for a draft).
     * @param string   $edit_url    Editor URL.
     * @param int|null $property_id Property the page's form books, when known.
     * @param bool     $adopted     Whether setup reused the activation page.
     */
    public function __construct(int $id, string $status, string $url, string $preview_url, string $edit_url, ?int $property_id = null, bool $adopted = \false)
    {
        $this->id = $id;
        $this->status = $status;
        $this->url = $url;
        $this->preview_url = $preview_url;
        $this->edit_url = $edit_url;
        $this->property_id = $property_id;
        $this->adopted = $adopted;
    }
    /**
     * Whether the page has published status.
     */
    public function is_published(): bool
    {
        return self::STATUS_PUBLISH === $this->status;
    }
    /** Whether setup may publish this page. */
    public function can_publish(): bool
    {
        return self::STATUS_DRAFT === $this->status || self::STATUS_PENDING === $this->status;
    }
    /**
     * The page as the REST API answers it.
     *
     * @return array{id:int,status:string,url:string,preview_url:string,edit_url:string}
     */
    public function to_array(): array
    {
        return array('id' => $this->id, 'status' => $this->status, 'url' => $this->url, 'preview_url' => $this->preview_url, 'edit_url' => $this->edit_url);
    }
}
