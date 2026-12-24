<?php
/**
 * Russian system setting lexicon for mxLocDoc.
 *
 * @package mxlocdoc
 * @subpackage lexicon
 */
$_lang['area_mxlocdoc:filesystem'] = 'Файловая система';
$_lang['area_mxlocdoc:navigation'] = 'Навигация';
$_lang['area_mxlocdoc:search'] = 'Поиск';
$_lang['area_mxlocdoc:cache'] = 'Кеш';

$_lang['setting_mxlocdoc.docs_path'] = 'Путь к документации';
$_lang['setting_mxlocdoc.docs_path_desc'] = 'Папка с Markdown-документацией относительно MODX core. Можно использовать placeholder [[+corePath]]. При установке пакет создаёт папку [[+corePath]]mxlocdoc/…/docs/, обновление и удаление пакета её не трогают. Корень сайта, core и служебные папки не принимаются.';

$_lang['setting_mxlocdoc.languages'] = 'Языки документации';
$_lang['setting_mxlocdoc.languages_desc'] = 'Список кодов языков через запятую (например en,ru). Пакет включает мультиязычный режим и ищет подпапки с этими кодами внутри папки документации. Пусто — мультиязычность выключена, документация читается из корня как есть.';

$_lang['setting_mxlocdoc.default_file'] = 'Файл по умолчанию';
$_lang['setting_mxlocdoc.default_file_desc'] = 'Markdown-файл, который открывается при входе в документацию без указанного пути.';

$_lang['setting_mxlocdoc.nav_file'] = 'Файл навигации';
$_lang['setting_mxlocdoc.nav_file_desc'] = 'Manifest-файл навигации внутри папки документации, например _sidebar.json или mxlocdoc.json.';

$_lang['setting_mxlocdoc.search_enabled'] = 'Включить поиск';
$_lang['setting_mxlocdoc.search_enabled_desc'] = 'Разрешает поиск по Markdown-файлам документации в manager UI.';

$_lang['setting_mxlocdoc.cache_ttl'] = 'TTL кеша';
$_lang['setting_mxlocdoc.cache_ttl_desc'] = 'Время жизни кеша навигации и поиска в секундах. 0 отключает TTL-кеширование.';

$_lang['setting_mxlocdoc.max_file_size'] = 'Максимальный размер файла';
$_lang['setting_mxlocdoc.max_file_size_desc'] = 'Максимальный размер читаемого Markdown-файла или ассета в байтах. 0 и неверное значение — 1048576.';

$_lang['setting_mxlocdoc.allowed_asset_extensions'] = 'Разрешенные расширения ассетов';
$_lang['setting_mxlocdoc.allowed_asset_extensions_desc'] = 'Список расширений файлов, которые можно отдавать из Markdown через connector, через запятую. Настройка только сужает список: jpg, jpeg, png, gif, webp, svg, pdf.';

$_lang['setting_mxlocdoc.max_depth'] = 'Глубина папок';
$_lang['setting_mxlocdoc.max_depth_desc'] = 'Сколько уровней вложенных папок просматривать. 0 и неверное значение — 10.';

$_lang['setting_mxlocdoc.max_files'] = 'Число файлов';
$_lang['setting_mxlocdoc.max_files_desc'] = 'Сколько файлов и пунктов меню обрабатывать за один запрос. 0 и неверное значение — 5000.';

$_lang['setting_mxlocdoc.max_nesting'] = 'Вложенность разметки';
$_lang['setting_mxlocdoc.max_nesting_desc'] = 'Сколько уровней вложенных цитат и списков разбирать в документе. Более глубокие показываются текстом. 0 и неверное значение — 20.';

$_lang['setting_mxlocdoc.hidden_access'] = 'Открывать скрытые документы по ссылке';
$_lang['setting_mxlocdoc.hidden_access_desc'] = 'Нет — документ с hidden: true закрыт и по прямой ссылке. Да — он только убран из меню и поиска.';
