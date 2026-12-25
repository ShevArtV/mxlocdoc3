<?php

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

// Константы MODX для статического анализа: значения не важны, важно наличие.
foreach ([
    'MODX_API_MODE' => true,
    'MODX_CONFIG_KEY' => 'config',
    'MODX_BASE_PATH' => '/modx/',
    'MODX_CORE_PATH' => '/modx/core/',
    'MODX_ASSETS_PATH' => '/modx/assets/',
    'MODX_MANAGER_PATH' => '/modx/manager/',
    'MODX_CONNECTORS_PATH' => '/modx/connectors/',
    'MODX_BASE_URL' => '/',
    'MODX_ASSETS_URL' => '/assets/',
    'MODX_MANAGER_URL' => '/manager/',
    'MODX_CONNECTORS_URL' => '/connectors/',
] as $name => $value) {
    if (!defined($name)) {
        define($name, $value);
    }
}

// Прежние имена классов: MODX 3 объявляет их при загрузке сайта.
require_once dirname(__DIR__, 2) . '/vendor/modx/revolution/core/include/deprecated.php';
foreach (['modX', 'modResource', 'modTemplateVar', 'modTemplate', 'modProcessor'] as $name) {
    $class = 'MODX\\Revolution\\' . ($name === 'modProcessor' ? 'Processors\\Processor' : $name);
    class_exists($name, false) || class_alias($class, $name);
}
