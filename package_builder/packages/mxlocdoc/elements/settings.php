<?php

return [
    'mxlocdoc.docs_path' => [
        'xtype' => 'textfield',
        // The installer creates a separate folder and saves its path before this vehicle runs.
        'value' => '',
        'area' => 'mxlocdoc:filesystem',
    ],
    'mxlocdoc.languages' => [
        'xtype' => 'textfield',
        'value' => 'en,ru',
        'area' => 'mxlocdoc:navigation',
    ],
    'mxlocdoc.default_file' => [
        'xtype' => 'textfield',
        'value' => 'README.md',
        'area' => 'mxlocdoc:navigation',
    ],
    'mxlocdoc.nav_file' => [
        'xtype' => 'textfield',
        'value' => '_sidebar.json',
        'area' => 'mxlocdoc:navigation',
    ],
    'mxlocdoc.search_enabled' => [
        'xtype' => 'combo-boolean',
        'value' => '1',
        'area' => 'mxlocdoc:search',
    ],
    'mxlocdoc.cache_ttl' => [
        'xtype' => 'numberfield',
        'value' => '300',
        'area' => 'mxlocdoc:cache',
    ],
    'mxlocdoc.max_file_size' => [
        'xtype' => 'numberfield',
        'value' => '1048576',
        'area' => 'mxlocdoc:filesystem',
    ],
    'mxlocdoc.max_depth' => [
        'xtype' => 'numberfield',
        'value' => '10',
        'area' => 'mxlocdoc:filesystem',
    ],
    'mxlocdoc.max_files' => [
        'xtype' => 'numberfield',
        'value' => '5000',
        'area' => 'mxlocdoc:filesystem',
    ],
    'mxlocdoc.max_nesting' => [
        'xtype' => 'numberfield',
        'value' => '20',
        'area' => 'mxlocdoc:filesystem',
    ],
    'mxlocdoc.hidden_access' => [
        'xtype' => 'combo-boolean',
        'value' => '0',
        'area' => 'mxlocdoc:navigation',
    ],
    'mxlocdoc.allowed_asset_extensions' => [
        'xtype' => 'textfield',
        'value' => 'jpg,jpeg,png,gif,webp,svg',
        'area' => 'mxlocdoc:filesystem',
    ],
];
