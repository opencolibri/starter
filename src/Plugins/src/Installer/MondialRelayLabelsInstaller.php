<?php

declare(strict_types=1);

namespace OpenColibri\Starter\Plugins\Installer;

use OpenColibri\Starter\Core\App;
use OpenColibri\Starter\Core\Util\Docker;
use OpenColibri\Starter\Core\Util\Symfony;

use function Castor\fs;
use function Castor\io;

/**
 * The "labels" option of the Mondial Relay plugin: the shipments and their PDF labels, exported by the BitBag Shipping
 * Export plugin. It shares the package and the bundle of mondial_relay, and adds only their configuration, in a file
 * of its own that tells whether the option is on.
 */
final readonly class MondialRelayLabelsInstaller implements GroupedPluginInstallerInterface, LicensedPluginInstallerInterface, DependentPluginInstallerInterface, DetectablePluginInstallerInterface
{
    public const string CONFIG = 'config/packages/opencolibri_sylius_mondial_relay_labels.yaml';

    /** Names the block of the credentials in .env, apart from the one of the relay points. */
    public const string ENV_MARKER = MondialRelayInstaller::PACKAGE . ' (labels)';

    /** The credentials of the shipment API, which are not the ones of the relay points. */
    public const string ENV_BLOCK = <<<'DOTENV'
        ###> opencolibri/sylius-mondial-relay-plugin (labels) ###
        # The login and the password of the Mondial Relay shipment API (Connect > Configuration des API > API V2.0): set
        # them in .env.local, or in the environment of the server.
        MONDIAL_RELAY_API_LOGIN=
        MONDIAL_RELAY_API_PASSWORD=
        ###< opencolibri/sylius-mondial-relay-plugin (labels) ###

        DOTENV;

    public function name(): string
    {
        return 'mondial_relay_labels';
    }

    public function description(): string
    {
        return 'Mondial Relay shipments and shipping labels from the admin, an option of mondial_relay, by OpenColibri';
    }

    public function package(): string
    {
        return MondialRelayInstaller::PACKAGE;
    }

    public function isInstalled(string $directory): bool
    {
        return is_file($directory . '/' . self::CONFIG);
    }

    public function license(): string
    {
        return 'MIT';
    }

    public function group(): string
    {
        return self::SHIPPING;
    }

    public function requires(): array
    {
        return ['mondial_relay', 'shipping_export'];
    }

    public function __invoke(App $app): void
    {
        io()->title('Adding Mondial Relay labels');

        // A shop that already has mondial_relay may run a version without the labels.
        Docker::run($app, \sprintf('composer require %s --no-scripts', escapeshellarg(MondialRelayInstaller::PACKAGE . ':' . MondialRelayInstaller::CONSTRAINT)));

        fs()->dumpFile($app->directory() . '/' . self::CONFIG, <<<'YAML'
            opencolibri_sylius_mondial_relay:
                labels:
                    login: '%env(MONDIAL_RELAY_API_LOGIN)%'
                    password: '%env(MONDIAL_RELAY_API_PASSWORD)%'
                    # customer_id: XXXXXXXX   # the customer id of the API, the brand code by default
                    # sandbox: true           # the Mondial Relay test environment, with its own credentials
                    # timeout: 10             # seconds to wait for the shipment API

            YAML);

        $env = $app->directory() . '/.env';

        if (file_exists($env) && !str_contains(fs()->readFile($env), '###> ' . self::ENV_MARKER . ' ###')) {
            fs()->appendToFile($env, "\n" . self::ENV_BLOCK);
        }

        Symfony::cacheClear($app);

        io()->note('Set MONDIAL_RELAY_API_LOGIN and MONDIAL_RELAY_API_PASSWORD in .env.local, then create a Mondial Relay shipping gateway in the admin (Configuration > Shipping gateways) to export the labels.');
    }
}
