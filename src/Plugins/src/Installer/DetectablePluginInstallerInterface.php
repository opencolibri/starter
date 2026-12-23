<?php

declare(strict_types=1);

namespace OpenColibri\Starter\Plugins\Installer;

/**
 * A plugin installer whose plugin composer.json alone cannot tell installed: an option of a plugin that shares its
 * Composer package (mondial_relay_labels, an option of mondial_relay).
 */
interface DetectablePluginInstallerInterface extends PluginInstallerInterface
{
    /**
     * @param string $directory the directory of the application
     */
    public function isInstalled(string $directory): bool;
}
