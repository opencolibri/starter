<?php

declare(strict_types=1);

namespace OpenColibri\Starter\Plugins\Installer;

use OpenColibri\Starter\Core\App;
use OpenColibri\Starter\Core\Util\Composer;
use OpenColibri\Starter\Core\Util\Database;
use OpenColibri\Starter\Core\Util\Docker;
use OpenColibri\Starter\Core\Util\Symfony;
use OpenColibri\Starter\Plugins\PluginRemoval;
use OpenColibri\Starter\Plugins\PluginResourceCopier;

use function Castor\io;

/**
 * Shipping costs from weight tables: a table gives the rate of each weight limit, in one currency, and a shipping method
 * with the "Table rate" calculator charges the rate of the order weight, picking a table per channel.
 */
final readonly class TableRateShippingInstaller implements GroupedPluginInstallerInterface, LicensedPluginInstallerInterface
{
    public const string PACKAGE = 'webgriffe/sylius-table-rate-shipping-plugin';

    /** The 2.x versions support Sylius 2. */
    public const string CONSTRAINT = '^2.0';

    public const string BUNDLE = 'Webgriffe\\SyliusTableRateShippingPlugin\\WebgriffeSyliusTableRateShippingPlugin';

    public const string LABEL = 'Table Rate Shipping';

    /** The code of the calculator the plugin adds to the shipping methods. */
    public const string CALCULATOR = 'table_rate';

    public function name(): string
    {
        return 'table_rate_shipping';
    }

    public function description(): string
    {
        return 'Shipping rates from weight tables, per channel, by Webgriffe';
    }

    public function package(): string
    {
        return self::PACKAGE;
    }

    public function license(): string
    {
        return 'MIT';
    }

    public function group(): string
    {
        return self::SHIPPING;
    }

    public function __invoke(App $app): void
    {
        io()->title('Adding Table Rate Shipping plugin');

        // The mapped schema before the plugin, to generate the migration of its table.
        $schema = Database::mappedSchema($app);

        Composer::allowContribRecipes($app);
        // The plugin has no recipe: clear the cache once its bundle, config and routes are there.
        Docker::run($app, \sprintf('composer require %s --no-scripts', escapeshellarg(self::PACKAGE . ':' . self::CONSTRAINT)));
        Symfony::addBundle($app, self::BUNDLE);

        // Its config (the rate tables and the calculator, without its MySQL migrations) and its admin routes, under the
        // admin path of the application.
        PluginResourceCopier::copy($app, 'table_rate_shipping');

        Symfony::cacheClear($app);
        // The migrations the plugin ships are written for MySQL: generate the one of its table, once the others are run.
        Database::migrate($app);
        Database::generatePluginMigration($app, PluginRemoval::addDescription(self::LABEL), $schema);
        Database::migrate($app);

        io()->note('Create a rate table in the admin (Configuration > Shipping table rates), then choose the "Table rate" calculator in a shipping method.');
    }
}
