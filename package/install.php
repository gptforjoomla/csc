<?php

declare(strict_types=1);

use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Installer\InstallerScriptTrait;

\defined('_JEXEC') || die;

if (!trait_exists(InstallerScriptTrait::class)) {
    class Pkg_CscInstallerScript
    {
        public function preflight($type, $adapter)
        {
            throw new \RuntimeException('CSC 6 requires Joomla 6 and PHP 8.3 or later.');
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
