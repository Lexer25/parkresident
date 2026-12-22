<?php defined('SYSPATH') OR die('No direct access allowed.');

return array(
	// Показывать ли настройки/проверку БД только авторизованным пользователям.
	// Если модуль используется для первичной настройки без входа, поставьте FALSE.
	'require_auth' => TRUE,

	// Путь к isql.exe. При необходимости переопределите в application/config/setup.php
	'isql_path' => 'C:\Program Files (x86)\Firebird\Firebird_1_5_6\bin\isql.exe',
);
