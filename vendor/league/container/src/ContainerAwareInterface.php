<?php

declare (strict_types=1);
namespace AmeliaStayVendor\League\Container;

defined( 'ABSPATH' ) || exit;

interface ContainerAwareInterface
{
    public function getContainer(): DefinitionContainerInterface;
    public function setContainer(DefinitionContainerInterface $container): ContainerAwareInterface;
}
