<?php

declare (strict_types=1);
namespace AmeliaStayVendor\League\Container\ServiceProvider;

defined( 'ABSPATH' ) || exit;

use AmeliaStayVendor\League\Container\ContainerAwareTrait;
abstract class AbstractServiceProvider implements ServiceProviderInterface
{
    use ContainerAwareTrait;
    /**
     * @var string
     */
    protected $identifier;
    public function getIdentifier(): string
    {
        return $this->identifier ?? get_class($this);
    }
    public function setIdentifier(string $id): ServiceProviderInterface
    {
        $this->identifier = $id;
        return $this;
    }
}
