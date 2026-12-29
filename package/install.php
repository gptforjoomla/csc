<?php

declare(strict_types=1);

use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Installer\InstallerScriptTrait;
use Joomla\CMS\Language\Text;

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
};
