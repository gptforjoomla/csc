<?php

declare(strict_types=1);

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\Installer;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Installer\InstallerScriptTrait;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') || die;

if (!trait_exists(InstallerScriptTrait::class)) {
    class Pkg_CscInstallerScript
    {
        public function preflight($type, $adapter)
        {
            $key = 'PKG_CSC_INSTALL_REQUIREMENTS';
            $message = class_exists(Text::class) ? Text::_($key) : $key;
            throw new \RuntimeException($message === $key ? 'CSC 6 requires Joomla 6 and PHP 8.3 or later.' : $message);
        }
    }

    return;
}

return new class implements InstallerScriptInterface {
    use InstallerScriptTrait;

    public function __construct()
    {
        $this->minimumJoomla = '6.0.0';
        $this->minimumPhp = '8.3.0';
    }

    /** Uninstall the obsolete console child owned by this package after its Task replacement is installed. */
    public function postflight(string $type, InstallerAdapter $adapter): bool
    {
        if (!in_array($type, ['install', 'update'], true)) {
            return true;
        }

        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select($db->quoteName('legacy.extension_id'))
            ->from($db->quoteName('#__extensions', 'legacy'))
            ->innerJoin($db->quoteName('#__extensions', 'owner')
                . ' ON ' . $db->quoteName('owner.extension_id') . ' = ' . $db->quoteName('legacy.package_id'))
            ->where($db->quoteName('owner.type') . ' = ' . $db->quote('package'))
            ->where($db->quoteName('owner.element') . ' = ' . $db->quote('pkg_csc'))
            ->where($db->quoteName('legacy.type') . ' = ' . $db->quote('plugin'))
            ->where($db->quoteName('legacy.folder') . ' = ' . $db->quote('console'))
            ->where($db->quoteName('legacy.element') . ' = ' . $db->quote('csc'));
        $id = (int) $db->setQuery($query)->loadResult();
        if ($id === 0) {
            return true;
        }

        $installer = new Installer();
        $installer->setDatabase($db);
        $installer->setPackageUninstall(true);

        return (bool) $installer->uninstall('plugin', $id);
    }
};
