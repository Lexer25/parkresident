<?php defined('SYSPATH') OR die('No direct access allowed.');

/**
 * Вспомогательные проверки для мастера настройки.
 *
 * @package    ParkResident/Setup
 * @category   Base
 * @author     Artonit
 * @copyright  (c) 2025 Artonit Team
 * @license    http://artonit/ru
 */
class Model_Wizard extends Model {

	/**
	 * Проверить, что категории доступа с таким названием ещё нет.
	 *
	 * Метод возвращает TRUE, если категория отсутствует.
	 *
	 * @param string $name
	 * @return boolean
	 */
	public static function checkAccessNameIsPresent($name)
	{
		$name = iconv('UTF-8', 'windows-1251//TRANSLIT//IGNORE', (string) $name);

		$query = DB::query(
			Database::SELECT,
			'select count(*) from accessname an where an.name = '.self::_quote($name)
		)
			->execute(Database::instance('fb'))
			->get('COUNT');

		return ( ! $query);
	}

	/**
	 * Экранировать строку для Firebird SQL.
	 *
	 * @param string $value
	 * @return string
	 */
	protected static function _quote($value)
	{
		return "'".str_replace("'", "''", (string) $value)."'";
	}
}
