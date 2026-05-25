<?php

namespace ChelBit\Base\Installer\Core;

interface Installable
{
    public function install();

    public function uninstall();
}