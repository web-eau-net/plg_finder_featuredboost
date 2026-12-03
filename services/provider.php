<?php
/**
 * @package     Webeau.Plugin
 * @subpackage  Finder.FeaturedBoost
 * @copyright   (C) 2026 web-eau.net
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Joomla\Event\DispatcherInterface;
use Webeau\Plugin\Finder\FeaturedBoost\Extension\FeaturedBoost;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(
            PluginInterface::class,
            function (Container $container) {
                $plugin = new FeaturedBoost(
                    $container->get(DispatcherInterface::class),
                    (array) PluginHelper::getPlugin('finder', 'featuredboost')
                );
                $plugin->setApplication(Factory::getApplication());
                $plugin->setDatabase($container->get(DatabaseInterface::class));

                return $plugin;
            }
        );
    }
};
