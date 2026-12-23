<?php

declare(strict_types=1);

namespace OpenColibri\Starter\Plugins\Remover;

use OpenColibri\Starter\Core\App;
use OpenColibri\Starter\Core\Component\RemoverInterface;
use OpenColibri\Starter\Core\Util\Docker;
use OpenColibri\Starter\Core\Util\Symfony;
use OpenColibri\Starter\Plugins\Installer\MondialRelayLabelsInstaller;

use function Castor\fs;
use function Castor\io;

/**
 * Turns the labels off: the Mondial Relay shipping gateways and their exports go, the relay points and the Shipping
 * Export plugin stay, like the labels already saved in shipping_labels/.
 */
final readonly class MondialRelayLabelsRemover implements RemoverInterface
{
    /** The Mondial Relay data the BitBag plugin would no longer handle, the exports before their gateways. */
    private const array SQL = [
        "DELETE FROM bitbag_shipping_export WHERE shipping_gateway_id IN (SELECT id FROM bitbag_shipping_gateway WHERE code = 'mondial_relay')",
        "DELETE FROM bitbag_shipping_gateway_method WHERE shipping_gateway_id IN (SELECT id FROM bitbag_shipping_gateway WHERE code = 'mondial_relay')",
        "DELETE FROM bitbag_shipping_gateway WHERE code = 'mondial_relay'",
    ];

    public function name(): string
    {
        return 'mondial_relay_labels';
    }

    public function description(): string
    {
        return 'Remove the Mondial Relay labels and shipping gateways, by OpenColibri';
    }

    public function __invoke(App $app): void
    {
        io()->title('Removing Mondial Relay labels');

        foreach (self::SQL as $sql) {
            Docker::run($app, 'bin/console dbal:run-sql ' . escapeshellarg($sql));
        }

        fs()->remove($app->directory() . '/' . MondialRelayLabelsInstaller::CONFIG);

        $env = $app->directory() . '/.env';

        if (file_exists($env)) {
            $content = fs()->readFile($env);
            $replaced = preg_replace(\sprintf(
                '/\R?###> %1$s ###.*?###< %1$s ###\R?/s',
                preg_quote(MondialRelayLabelsInstaller::ENV_MARKER, '/'),
            ), '', $content);

            if (null !== $replaced && $replaced !== $content) {
                fs()->dumpFile($env, $replaced);
            }
        }

        Symfony::cacheClear($app);
    }
}
