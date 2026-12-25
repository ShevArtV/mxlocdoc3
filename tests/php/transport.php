<?php

namespace xPDO\Transport;

class xPDOTransport
{
    const PACKAGE_ACTION = 'package_action';
    const PREEXISTING_MODE = 'preexisting_mode';
    const RESTORE_PREEXISTING = 2;
    const ACTION_INSTALL = 0;
    const ACTION_UPGRADE = 1;
    const ACTION_UNINSTALL = 2;
    public $xpdo;
    public $_preserved = array();
}
