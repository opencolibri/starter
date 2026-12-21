<?php

declare(strict_types=1);

namespace OpenColibri\Starter\Plugins\Remover;

use OpenColibri\Starter\Core\App;
use OpenColibri\Starter\Core\Component\RemoverInterface;
use OpenColibri\Starter\Core\Util\Composer;
use OpenColibri\Starter\Core\Util\Docker;
use OpenColibri\Starter\Core\Util\Symfony;
use OpenColibri\Starter\Plugins\Installer\TableRateShippingInstaller;
use OpenColibri\Starter\Plugins\PluginRemoval;

use function Castor\finder;
use function Castor\fs;
use function Castor\io;

final readonly class TableRateShippingRemover implements RemoverInterface
{
    public function name(): string
    {
        return 'table_rate_shipping';
    }

    public function description(): string
    {
        return 'Remove the weight rate tables, their shipping methods are disabled, by Webgriffe';
    }

    public function __invoke(App $app): void
    {
        io()->title('Removing Table Rate Shipping plugin');

        // Rolls back a plugin that never left this application, or prepares the migration dropping its table.
        $removal = PluginRemoval::start($app, TableRateShippingInstaller::LABEL, TableRateShippingInstaller::PACKAGE);

        // A calculator Sylius would no longer find, at checkout and in the shipping method form: these shipping methods
        // are disabled, with a flat rate to configure before enabling them again.
        Docker::run($app, 'bin/console dbal:run-sql ' . escapeshellarg(\sprintf(
            "UPDATE sylius_shipping_method SET calculator = 'flat_rate', configuration = '[]', is_enabled = false WHERE calculator = '%s'",
            TableRateShippingInstaller::CALCULATOR,
        )));

        Composer::allowContribRecipes($app);

        foreach (finder()->files()->in(\dirname(__DIR__, 2) . '/resources/table_rate_shipping') as $file) {
            fs()->remove($app->directory() . '/' . $file->getRelativePathname());
        }

        $bundles = $app->directory() . '/config/bundles.php';
        $content = fs()->readFile($bundles);
        $replaced = preg_replace(\sprintf('/^\s*%s::class\s*=>.*\R/m', preg_quote(TableRateShippingInstaller::BUNDLE, '/')), '', $content);

        if (null !== $replaced && $replaced !== $content) {
            fs()->dumpFile($bundles, $replaced);
        }

        Docker::run($app, 'composer remove ' . TableRateShippingInstaller::PACKAGE);
        Symfony::cacheClear($app);
        $removal->finish($app);
    }
}
