<?php defined('SYSPATH') OR die('No direct access allowed.');
/**
 * @package    ParkResident/Gate
 * @category   Model
 * @author     Artonit
 * @copyright  (c) 2026 Artonit Team
 * @license    http://artonit/ru
 */

/**
 * Настройки подключения к CVS.
 *
 * Значения хранятся в HL_SETTING (NAME / VALUE_STR / VALUE_INT).
 */
class Model_Cvs extends Model {

	const NAME_PROTOCOL = 'cvs_protocol';
	const NAME_IP = 'cvs_ip';
	const NAME_PORT = 'cvs_port';
	const NAME_URL = 'cvs_url';

	const DEFAULT_PROTOCOL = 'http';
	const DEFAULT_PORT = '8080';
	const DEFAULT_URL = '/cvs';

	/**
	 * Значения по умолчанию для формы.
	 *
	 * @return array
	 */
	public static function defaults()
	{
		return array(
			self::NAME_PROTOCOL => self::DEFAULT_PROTOCOL,
			self::NAME_IP => '',
			self::NAME_PORT => self::DEFAULT_PORT,
			self::NAME_URL => self::DEFAULT_URL,
		);
	}

	/**
	 * Прочитать настройки из HL_SETTING.
	 *
	 * Для совместимости с прежними настройками ip_cvs / port_cvs они
	 * используются, только если новые параметры ещё не сохранены.
	 *
	 * @return array
	 */
	public static function load()
	{
		$settings = self::defaults();
		$rows = array();

		$sql = "SELECT NAME, VALUE_STR, VALUE_INT
			FROM HL_SETTING
			WHERE UPPER(NAME) IN
				('CVS_PROTOCOL', 'CVS_IP', 'CVS_PORT', 'CVS_URL', 'IP_CVS', 'PORT_CVS')";

		try
		{
			$rows = DB::query(Database::SELECT, $sql)
				->execute(Database::instance('fb'))
				->as_array();
		}
		catch (Exception $e)
		{
			Log::instance()->add(Log::ERROR, 'Не удалось прочитать настройки CVS: '.$e->getMessage());
			return $settings;
		}

		$values = array();
		foreach ($rows as $row)
		{
			$row = array_change_key_case($row, CASE_UPPER);
			$name = strtoupper(trim((string) Arr::get($row, 'NAME')));
			if ($name === '')
				continue;

			$value = Arr::get($row, 'VALUE_STR');
			if ($value === NULL OR $value === '')
			{
				$value = Arr::get($row, 'VALUE_INT');
			}

			if ($value !== NULL)
			{
				$values[$name] = self::toUtf8((string) $value);
			}
		}

		$protocol = strtolower(trim((string) Arr::get($values, 'CVS_PROTOCOL', self::DEFAULT_PROTOCOL)));
		if ( ! in_array($protocol, array('http', 'https'), TRUE))
		{
			$protocol = self::DEFAULT_PROTOCOL;
		}

		$ip = trim((string) Arr::get($values, 'CVS_IP', Arr::get($values, 'IP_CVS', '')));

		$url = trim((string) Arr::get($values, 'CVS_URL', self::DEFAULT_URL));
		if ($url === '')
		{
			$url = self::DEFAULT_URL;
		}

		if ($protocol === 'https')
		{
			$port = '443';
		}
		else
		{
			$port = trim((string) Arr::get($values, 'CVS_PORT', Arr::get($values, 'PORT_CVS', self::DEFAULT_PORT)));
			$port = self::isPort($port) ? (string) (int) $port : self::DEFAULT_PORT;
		}

		$settings[self::NAME_PROTOCOL] = $protocol;
		$settings[self::NAME_IP] = $ip;
		$settings[self::NAME_PORT] = $port;
		$settings[self::NAME_URL] = $url;

		return $settings;
	}

	/**
	 * Достать значения полей формы из POST (имена полей регистронезависимы,
	 * для удобства принимаются также короткие имена protocol/ip/port/url).
	 *
	 * @param  array $post
	 * @return array
	 */
	public static function extractInput(array $post)
	{
		$lower = array();
		foreach ($post as $key => $value)
		{
			$lower[strtolower($key)] = $value;
		}

		$aliases = array(
			self::NAME_PROTOCOL => array('cvs_protocol', 'protocol'),
			self::NAME_IP => array('cvs_ip', 'ip'),
			self::NAME_PORT => array('cvs_port', 'port'),
			self::NAME_URL => array('cvs_url', 'url'),
		);

		$input = array();
		foreach ($aliases as $field => $keys)
		{
			$value = '';
			foreach ($keys as $key)
			{
				if (array_key_exists($key, $lower))
				{
					$value = is_scalar($lower[$key]) ? (string) $lower[$key] : '';
					break;
				}
			}
			$input[$field] = $value;
		}

		return $input;
	}

	/**
	 * Есть ли в массиве POST хотя бы одно поле настроек CVS.
	 *
	 * @param  array $post
	 * @return boolean
	 */
	public static function hasInput(array $post)
	{
		$keys = array('cvs_protocol', 'cvs_ip', 'cvs_port', 'cvs_url', 'protocol', 'ip', 'port', 'url');

		foreach (array_keys($post) as $key)
		{
			if (in_array(strtolower($key), $keys, TRUE))
				return TRUE;
		}

		return FALSE;
	}

	/**
	 * Собрать URL подключения из настроек.
	 *
	 * @param  array  $settings
	 * @param  string $append  дополнительный путь (например, dashboard/opengate)
	 * @return string
	 */
	public static function buildUrl(array $settings, $append = '')
	{
		$settings = array_merge(self::defaults(), $settings);
		$protocol = $settings[self::NAME_PROTOCOL];
		$ip = trim((string) $settings[self::NAME_IP]);
		$port = (string) $settings[self::NAME_PORT];
		$path = trim((string) $settings[self::NAME_URL], '/');

		$url = $protocol.'://'.$ip.':'.$port;
		if ($path !== '')
		{
			$url .= '/'.$path;
		}

		$append = ltrim((string) $append, '/');
		if ($append !== '')
		{
			$url .= '/'.$append;
		}

		return $url;
	}

	/**
	 * Проверить доступность CVS по собранному URL.
	 *
	 * Успехом считается любой полученный HTTP-ответ, независимо от его кода.
	 *
	 * @param  string $url
	 * @return boolean
	 */
	public static function checkConnection($url)
	{
		if ( ! function_exists('curl_init'))
		{
			Log::instance()->add(Log::ERROR, 'Проверка подключения к CVS невозможна: не установлено расширение cURL');
			return FALSE;
		}

		$ch = curl_init($url);
		if ($ch === FALSE)
			return FALSE;

		curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
		curl_setopt($ch, CURLOPT_TIMEOUT, 5);
		curl_setopt($ch, CURLOPT_FOLLOWLOCATION, FALSE);
		// CVS обычно расположен во внутренней сети и может использовать самоподписанный сертификат.
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);

		$response = curl_exec($ch);
		$errno = curl_errno($ch);
		$error = curl_error($ch);
		curl_close($ch);

		if ($errno === 0 AND $response !== FALSE)
			return TRUE;

		Log::instance()->add(Log::NOTICE, 'Проверка подключения к CVS '.$url.' завершилась ошибкой: '.$error);
		return FALSE;
	}

	/**
	 * Проверить и нормализовать настройки.
	 *
	 * @param  array $input
	 * @param  array $errors  заполняется сообщениями об ошибках
	 * @return array|false     нормализованные значения или FALSE при ошибках
	 */
	public static function validate(array $input, &$errors = NULL)
	{
		$errors = array();
		$data = self::defaults();

		$protocol = strtolower(trim((string) Arr::get($input, self::NAME_PROTOCOL, '')));
		if ( ! in_array($protocol, array('http', 'https'), TRUE))
		{
			$errors[self::NAME_PROTOCOL] = 'Протокол должен быть http или https.';
			$protocol = self::DEFAULT_PROTOCOL;
		}
		$data[self::NAME_PROTOCOL] = $protocol;

		$ip = trim((string) Arr::get($input, self::NAME_IP, ''));
		if ($ip === '')
		{
			$errors[self::NAME_IP] = 'Укажите IP-адрес.';
		}
		elseif (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === FALSE)
		{
			$errors[self::NAME_IP] = 'Укажите корректный IP-адрес (например, 192.168.1.10).';
		}
		$data[self::NAME_IP] = $ip;

		if ($protocol === 'https')
		{
			// Для HTTPS порт всегда 443, даже если в POST пришло другое значение.
			$port = '443';
		}
		else
		{
			$port = trim((string) Arr::get($input, self::NAME_PORT, ''));
			if ( ! self::isPort($port))
			{
				$errors[self::NAME_PORT] = 'Порт должен быть целым числом от 1 до 65535.';
			}
			else
			{
				$port = (string) (int) $port;
			}
		}
		$data[self::NAME_PORT] = $port;

		$url = trim((string) Arr::get($input, self::NAME_URL, ''));
		if ($url === '')
		{
			$errors[self::NAME_URL] = 'Укажите путь к CVS.';
		}
		elseif (strlen(self::toDb($url)) > 100)
		{
			$errors[self::NAME_URL] = 'Путь к CVS не должен превышать 100 символов.';
		}
		$data[self::NAME_URL] = $url;

		return empty($errors) ? $data : FALSE;
	}

	/**
	 * Строгое целое число — допустимый TCP-порт.
	 *
	 * @param  mixed $port
	 * @return boolean
	 */
	public static function isPort($port)
	{
		if ( ! is_scalar($port))
			return FALSE;

		$port = trim((string) $port);
		if ($port === '' OR ! preg_match('/^[0-9]+$/', $port))
			return FALSE;

		$number = (int) $port;
		return ($number >= 1 AND $number <= 65535);
	}

	/**
	 * Записать настройки в HL_SETTING.
	 *
	 * @param  array $settings
	 * @return boolean
	 */
	public static function save(array $settings)
	{
		$db = NULL;

		try
		{
			$db = Database::instance('fb');
			$existing = self::existingNames($db);

			$fields = array(
				self::NAME_PROTOCOL => array('column' => 'VALUE_STR', 'value' => self::toDb($settings[self::NAME_PROTOCOL]), 'quote' => TRUE),
				self::NAME_IP => array('column' => 'VALUE_STR', 'value' => self::toDb($settings[self::NAME_IP]), 'quote' => TRUE),
				self::NAME_PORT => array('column' => 'VALUE_INT', 'value' => (int) $settings[self::NAME_PORT], 'quote' => FALSE),
				self::NAME_URL => array('column' => 'VALUE_STR', 'value' => self::toDb($settings[self::NAME_URL]), 'quote' => TRUE),
			);

			$db->begin();

			foreach ($fields as $canonical => $field)
			{
				$upper = strtoupper($canonical);
				$value = $field['quote']
					? self::quote($field['value'])
					: (string) $field['value'];

				if (isset($existing[$upper]))
				{
					$name = self::quote($canonical);
					$sql = 'UPDATE HL_SETTING SET '.$field['column'].' = '.$value;
					$sql .= ($field['column'] === 'VALUE_INT') ? ', VALUE_STR = NULL' : ', VALUE_INT = NULL';
					if ($existing[$upper] !== $canonical)
					{
						$sql .= ', NAME = '.$name;
					}
					$sql .= ' WHERE UPPER(NAME) = '.self::quote($upper);

					DB::query(Database::UPDATE, $sql)->execute($db);
				}
				else
				{
					$name = self::quote($canonical);
					$sql = 'INSERT INTO HL_SETTING (NAME, '.$field['column'].') VALUES ('.$name.', '.$value.')';

					DB::query(Database::INSERT, $sql)->execute($db);
					$existing[$upper] = $canonical;
				}
			}

			$db->commit();
			return TRUE;
		}
		catch (Exception $e)
		{
			if ($db !== NULL)
			{
				try
				{
					$db->rollback();
				}
				catch (Exception $rollback_error)
				{
					Log::instance()->add(Log::ERROR, 'Не удалось откатить сохранение настроек CVS: '.$rollback_error->getMessage());
				}
			}

			Log::instance()->add(Log::ERROR, 'Не удалось сохранить настройки CVS: '.$e->getMessage());
			return FALSE;
		}
	}

	/**
	 * Существующие имена новых параметров (важно для Firebird: значение NAME
	 * сравнивается с учётом регистра).
	 *
	 * @param  Database $db
	 * @return array     UPPER(NAME) => фактическое NAME
	 */
	protected static function existingNames($db)
	{
		$names = array();
		$sql = "SELECT NAME FROM HL_SETTING
			WHERE UPPER(NAME) IN ('CVS_PROTOCOL', 'CVS_IP', 'CVS_PORT', 'CVS_URL')";

		$rows = DB::query(Database::SELECT, $sql)
			->execute($db)
			->as_array();

		foreach ($rows as $row)
		{
			$row = array_change_key_case($row, CASE_UPPER);
			$name = Arr::get($row, 'NAME');
			if ($name !== NULL)
			{
				$names[strtoupper($name)] = $name;
			}
		}

		return $names;
	}

	/**
	 * Строка для SQL в кодировке БД.
	 *
	 * @param  string $value
	 * @return string
	 */
	protected static function toDb($value)
	{
		$value = (string) $value;
		if (function_exists('mb_check_encoding') AND mb_check_encoding($value, 'UTF-8'))
		{
			$converted = @iconv('UTF-8', 'windows-1251//TRANSLIT', $value);
			if ($converted !== FALSE)
				return $converted;
		}
		return $value;
	}

	/**
	 * Строка из БД в UTF-8.
	 *
	 * @param  string $value
	 * @return string
	 */
	protected static function toUtf8($value)
	{
		$value = (string) $value;
		if ($value === '')
			return $value;

		if (function_exists('mb_check_encoding') AND mb_check_encoding($value, 'UTF-8'))
			return $value;

		$converted = @iconv('windows-1251', 'UTF-8//IGNORE', $value);
		return ($converted !== FALSE) ? $converted : $value;
	}

	/**
	 * @param  string $value
	 * @return string
	 */
	protected static function quote($value)
	{
		return "'".str_replace("'", "''", $value)."'";
	}
}
