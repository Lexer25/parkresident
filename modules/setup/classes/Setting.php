<?php

/**
 * @package    ParkResident/Garage
 * @category   Base
 * @author     Artonit
 * @copyright  (c) 2025 Artonit Team
 * @license    http://artonit/ru
 */

/**
 * Работа с таблицей HL_SETTING.
 */
class Setting {

	/**
	 * Получить список имён параметров.
	 *
	 * @return array
	 */
	public function getNameList()
	{
		$sql = 'select * from hl_setting';

		try
		{
			return DB::query(Database::SELECT, $sql)
				->execute(Database::instance('fb'))
				->as_array();
		}
		catch (Exception $e)
		{
			Log::instance()->add(Log::ERROR, 'Не удалось получить список параметров: '.$e->getMessage());
			return array();
		}
	}

	/**
	 * Получить значение параметра.
	 *
	 * @param string $name
	 * @param mixed $default
	 * @return mixed
	 */
	public static function get($name, $default = NULL)
	{
		$sql = 'select coalesce(hls.value_str, hls.value_int) as SETTING_VALUE
				from hl_setting hls
				where hls.name = '.self::_quote(self::_encode((string) $name));

		try
		{
			$value = DB::query(Database::SELECT, $sql)
				->execute(Database::instance('fb'))
				->get('SETTING_VALUE');

			return ($value === NULL) ? $default : $value;
		}
		catch (Exception $e)
		{
			Log::instance()->add(Log::ERROR, 'Не удалось получить параметр '.$name.': '.$e->getMessage());
			return $default;
		}
	}

	/**
	 * Добавить или обновить параметр.
	 *
	 * @param string $name
	 * @param mixed $value
	 * @param string $type int|str
	 * @return boolean
	 */
	public function update($name, $value, $type)
	{
		$name = trim((string) $name);

		if ( ! preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $name))
		{
			self::_flash('e_mess', 'Недопустимое имя параметра.');
			return FALSE;
		}

		if ( ! in_array($type, array('int', 'str'), TRUE))
		{
			self::_flash('e_mess', 'Недопустимый тип параметра.');
			return FALSE;
		}

		if ($type === 'int')
		{
			if ($value === NULL OR $value === '')
			{
				$value = 0;
			}

			if ( ! preg_match('/^-?\d+$/', (string) $value))
			{
				self::_flash('e_mess', 'Значение должно быть целым числом.');
				return FALSE;
			}

			$value = (int) $value;
		}
		else
		{
			$value = self::_encode((string) $value);
		}

		$name_db = self::_encode($name);

		try
		{
			$count = DB::query(
				Database::SELECT,
				'select count(*) from hl_setting hls where hls.name = '.self::_quote($name_db)
			)
				->execute(Database::instance('fb'))
				->get('COUNT');

			if ($count > 0)
			{
				if ($type === 'int')
				{
					$sql = 'update hl_setting set value_int = '.(int) $value.', value_str = NULL where name = '.self::_quote($name_db);
				}
				else
				{
					$sql = 'update hl_setting set value_str = '.self::_quote($value).', value_int = NULL where name = '.self::_quote($name_db);
				}

				DB::query(Database::UPDATE, $sql)
					->execute(Database::instance('fb'));
			}
			else
			{
				if ($type === 'int')
				{
					$sql = 'insert into hl_setting (name, value_int) values ('.self::_quote($name_db).', '.(int) $value.')';
				}
				else
				{
					$sql = 'insert into hl_setting (name, value_str) values ('.self::_quote($name_db).', '.self::_quote($value).')';
				}

				DB::query(Database::INSERT, $sql)
					->execute(Database::instance('fb'));
			}

			self::_flash('ok_mess', 'Параметр сохранён.');
			return TRUE;
		}
		catch (Exception $e)
		{
			self::_flash('e_mess', 'Ошибка сохранения параметра: '.$e->getMessage());
			Log::instance()->add(Log::ERROR, 'Ошибка сохранения параметра '.$name.': '.$e->getMessage());
			return FALSE;
		}
	}

	/**
	 * Записать HTML-безопасное сообщение в сессию.
	 *
	 * @param string $type
	 * @param string $message
	 */
	protected static function _flash($type, $message)
	{
		Session::instance()->set($type, array(HTML::chars($message)));
	}

	/**
	 * Экранировать строку для Firebird SQL (UTF-8 строка не перекодируется).
	 *
	 * @param string $value
	 * @return string
	 */
	protected static function _quote($value)
	{
		return "'".str_replace("'", "''", (string) $value)."'";
	}

	/**
	 * Перекодировать строку для БД (WIN1251).
	 *
	 * @param string $value
	 * @return string
	 */
	protected static function _encode($value)
	{
		$encoded = iconv('UTF-8', 'windows-1251//TRANSLIT//IGNORE', (string) $value);

		return ($encoded === FALSE) ? (string) $value : $encoded;
	}
}
