<?php defined('SYSPATH') OR die('No direct access allowed.');

/**
 * Работа с базой данных СКУД из модуля настройки.
 *
 * @package    ParkResident/Setup
 * @category   Base
 * @author     Artonit
 * @copyright  (c) 2025 Artonit Team
 * @license    http://artonit/ru
 */
class Model_Parkdb extends Model {

	// Имя подключения к БД
	public $_connectName = 'fb';

	// Путь к базе данных
	public $db_path;

	// Адрес и порт транспортного сервера
	public $serverIP;
	public $serverPort;

	// Текст последней ошибки
	public $mess;

	public function __construct($_connectName = 'fb')
	{
		$this->_connectName = $_connectName;

		$about = $this->aboutDB($_connectName);

		$this->db_path = iconv('cp866', 'UTF-8//IGNORE', (string) Arr::get($about, 'pathDB', ''));
		$this->serverIP = iconv('cp866', 'UTF-8//IGNORE', (string) Arr::get($about, 'Server', ''));

		if ($this->serverIP === '')
		{
			$this->serverIP = 'localhost';
		}

		$this->serverPort = 3050;
	}

	/**
	 * Получить путь к БД и адрес сервера из настроек ODBC.
	 *
	 * @param string $sourcename
	 * @return array
	 */
	public function aboutDB($sourcename)
	{
		$config = Kohana::$config->load('database');
		$fbinfo = $config->get($sourcename, array());
		$connection = Arr::get($fbinfo, 'connection', array());
		$dsn = (string) Arr::get($connection, 'dsn', '');
		$dsn_name = Arr::get(explode(':', $dsn), 1, '');

		$registry_key = 'HKEY_LOCAL_MACHINE\SOFTWARE\Wow6432Node\ODBC\ODBC.INI\\'.$dsn_name;

		$reg_database = shell_exec(
			'C:\Windows\system32\reg.exe query '.escapeshellarg($registry_key).' /v "Database"'
		);
		$database_parts = explode('REG_SZ', (string) $reg_database);

		$reg_server = shell_exec(
			'C:\Windows\system32\reg.exe query '.escapeshellarg($registry_key).' /v "Server"'
		);
		$server_parts = explode('REG_SZ', (string) $reg_server);

		return array(
			'connectName' => $sourcename,
			'dsn'         => $dsn,
			'pathDB'      => trim(Arr::get($database_parts, 1, '')),
			'Server'      => trim(Arr::get($server_parts, 1, '')),
		);
	}

	/**
	 * Проверить наличие таблицы.
	 *
	 * @param string $table
	 * @return boolean
	 */
	public function checkTableIsPresent($table)
	{
		$sql = 'select distinct RDB$RELATION_NAME
				from RDB$RELATION_FIELDS
				where RDB$RELATION_NAME = '.$this->_quote((string) $table);

		$query = DB::query(Database::SELECT, $sql)
			->execute($this->_db())
			->as_array();

		return (bool) $query;
	}

	/**
	 * Проверить наличие хранимой процедуры.
	 *
	 * @param string $name
	 * @return boolean
	 */
	public function checkProcedureIsPresent($name)
	{
		$sql = 'select distinct RDB$PROCEDURE_NAME
				from RDB$PROCEDURES
				where RDB$PROCEDURE_NAME = '.$this->_quote((string) $name);

		$query = DB::query(Database::SELECT, $sql)
			->execute($this->_db())
			->as_array();

		return (bool) $query;
	}

	/**
	 * Проверить наличие генератора GEN_<ИМЯ>_ID.
	 *
	 * @param string $name
	 * @return boolean
	 */
	public function checkGeneratorIsPresent($name)
	{
		$sql = 'select distinct RDB$GENERATOR_NAME
				from RDB$GENERATORS
				where RDB$GENERATOR_NAME = '.$this->_quote('GEN_'.$name.'_ID');

		$query = DB::query(Database::SELECT, $sql)
			->execute($this->_db())
			->as_array();

		return (bool) $query;
	}

	/**
	 * Проверить наличие триггера.
	 *
	 * @param string $name
	 * @return boolean
	 */
	public function checkTriggerIsPresent($name)
	{
		$sql = 'select distinct RDB$TRIGGER_NAME
				from RDB$TRIGGERS
				where RDB$TRIGGER_NAME = '.$this->_quote((string) $name);

		$query = DB::query(Database::SELECT, $sql)
			->execute($this->_db())
			->as_array();

		return (bool) $query;
	}

	/**
	 * Проверить наличие SQL-скрипта объекта.
	 *
	 * @param string $name
	 * @param boolean $data искать в config/sql/data
	 * @return boolean
	 */
	public function hasScript($name, $data = FALSE)
	{
		if ( ! $this->_isValidObjectName($name))
			return FALSE;

		return is_file($this->_scriptPath($name, $data));
	}

	/**
	 * Выполнить SQL-запрос без параметров.
	 *
	 * @param string $query
	 * @return boolean
	 */
	public function makeQuery($query)
	{
		Log::instance()->add(Log::DEBUG, 'Выполняется запрос: '.$query);

		try
		{
			$result = $this->_db()->query(NULL, $query);
			Log::instance()->add(Log::DEBUG, 'Запрос выполнен успешно.');
			return TRUE;
		}
		catch (Exception $e)
		{
			$this->mess = $e->getMessage();
			Log::instance()->add(Log::ERROR, 'Ошибка запроса: '.$this->mess);
			return FALSE;
		}
	}

	/**
	 * Получить описание таблицы.
	 *
	 * @param string $tableName
	 * @return array
	 */
	public function aboutTable($tableName)
	{
		$sql = 'select RDB$DESCRIPTION
				from RDB$RELATIONS
				where RDB$RELATION_NAME = '.$this->_quote((string) $tableName);

		$result = DB::query(Database::SELECT, $sql)
			->execute($this->_db())
			->as_array();

		return Arr::flatten($result);
	}

	/**
	 * Удалить таблицу.
	 *
	 * @param string $tableName
	 * @return boolean
	 */
	public function delTable($tableName)
	{
		if ( ! $this->_isValidObjectName($tableName))
		{
			$this->mess = 'Недопустимое имя таблицы.';
			return FALSE;
		}

		return $this->makeQuery('DROP TABLE '.$tableName);
	}

	/**
	 * Удалить все данные таблицы. Генератор таблицы не затрагивается.
	 *
	 * @param string $tableName
	 * @return boolean
	 */
	public function delTableData($tableName)
	{
		if ( ! $this->_isValidObjectName($tableName))
		{
			$this->mess = 'Недопустимое имя таблицы.';
			return FALSE;
		}

		return $this->makeQuery('DELETE FROM '.$tableName);
	}

	/**
	 * Загрузить данные из config/sql/data/<name>.sql.
	 *
	 * @param string $name
	 * @return boolean
	 */
	public function addTableData($name)
	{
		if ( ! $this->hasScript($name, TRUE))
		{
			$this->mess = 'Не найден скрипт данных для '.$name.'.';
			return FALSE;
		}

		return $this->_runIsql($this->_scriptPath($name, TRUE));
	}

	/**
	 * Создать таблицу из config/sql/<name>.sql.
	 *
	 * @param string $tableName
	 * @return boolean
	 */
	public function addTable($tableName)
	{
		if ( ! $this->hasScript($tableName))
		{
			$this->mess = 'Не найден SQL-скрипт для таблицы '.$tableName.'.';
			return FALSE;
		}

		return $this->_runIsql($this->_scriptPath($tableName));
	}

	/**
	 * Удалить генератор GEN_<ИМЯ>_ID.
	 *
	 * @param string $name
	 * @return boolean
	 */
	public function delGenerator($name)
	{
		if ( ! $this->_isValidObjectName($name))
		{
			$this->mess = 'Недопустимое имя генератора.';
			return FALSE;
		}

		return $this->makeQuery('DROP GENERATOR GEN_'.$name.'_ID');
	}

	/**
	 * Удалить процедуру.
	 *
	 * @param string $name
	 * @return boolean
	 */
	public function delProcedure($name)
	{
		if ( ! $this->_isValidObjectName($name))
		{
			$this->mess = 'Недопустимое имя процедуры.';
			return FALSE;
		}

		return $this->makeQuery('DROP PROCEDURE '.$name);
	}

	/**
	 * Создать процедуру из config/sql/<name>.sql.
	 *
	 * @param string $name
	 * @return boolean
	 */
	public function addProcedure($name)
	{
		if ( ! $this->hasScript($name))
		{
			$this->mess = 'Не найден SQL-скрипт для процедуры '.$name.'.';
			return FALSE;
		}

		return $this->_runIsql($this->_scriptPath($name));
	}

	/**
	 * Создать триггер.
	 *
	 * @param string $name
	 * @return boolean
	 */
	public function addTrigger($name)
	{
		return $this->addProcedure($name);
	}

	/**
	 * Удалить триггер.
	 *
	 * @param string $name
	 * @return boolean
	 */
	public function delTrigger($name)
	{
		if ( ! $this->_isValidObjectName($name))
		{
			$this->mess = 'Недопустимое имя триггера.';
			return FALSE;
		}

		return $this->makeQuery('DROP TRIGGER '.$name);
	}

	/**
	 * Получить список серверов.
	 *
	 * @return array
	 */
	public function getServers()
	{
		try
		{
			return DB::query(Database::SELECT, 'SELECT * FROM SERVER')
				->execute($this->_db())
				->as_array();
		}
		catch (Exception $e)
		{
			$this->mess = $e->getMessage();
			Log::instance()->add(Log::ERROR, 'Ошибка получения списка серверов: '.$this->mess);
			return array();
		}
	}

	/**
	 * Получить сервер по ID.
	 *
	 * @param integer $id_server
	 * @return array|null
	 */
	public function getServerById($id_server)
	{
		$sql = 'SELECT * FROM SERVER WHERE ID_SERVER = '.(int) $id_server;

		try
		{
			$result = DB::query(Database::SELECT, $sql)
				->execute($this->_db())
				->as_array();

			return ! empty($result) ? $result[0] : NULL;
		}
		catch (Exception $e)
		{
			$this->mess = $e->getMessage();
			Log::instance()->add(Log::ERROR, 'Ошибка получения сервера: '.$this->mess);
			return NULL;
		}
	}

	/**
	 * Добавить сервер.
	 *
	 * @param array $data
	 * @return boolean
	 */
	public function addServer($data)
	{
		$name = $this->_encode(Arr::get($data, 'NAME', ''));

		$sql = 'INSERT INTO SERVER (ID_DB, NAME, IP, PORT, "ACTIVE") VALUES ('.
			(int) Arr::get($data, 'ID_DB', 1).', '.
			$this->_quote($name).', '.
			(int) Arr::get($data, 'IP', 0).', '.
			(int) Arr::get($data, 'PORT', 0).', '.
			(int) Arr::get($data, 'ACTIVE', 0).')';

		return $this->makeQuery($sql);
	}

	/**
	 * Обновить сервер.
	 *
	 * @param integer $id
	 * @param array $data
	 * @return boolean
	 */
	public function updateServer($id, $data)
	{
		$name = $this->_encode(Arr::get($data, 'NAME', ''));

		$sql = 'UPDATE SERVER SET '.
			'ID_DB = '.(int) Arr::get($data, 'ID_DB', 1).', '.
			'NAME = '.$this->_quote($name).', '.
			'IP = '.(int) Arr::get($data, 'IP', 0).', '.
			'PORT = '.(int) Arr::get($data, 'PORT', 0).', '.
			'"ACTIVE" = '.(int) Arr::get($data, 'ACTIVE', 0).' '.
			'WHERE ID_SERVER = '.(int) $id;

		return $this->makeQuery($sql);
	}

	/**
	 * Удалить сервер.
	 *
	 * @param integer $id_server
	 * @return boolean
	 */
	public function deleteServer($id_server)
	{
		return $this->makeQuery('DELETE FROM SERVER WHERE ID_SERVER = '.(int) $id_server);
	}

	/**
	 * Добавить категорию доступа.
	 *
	 * @param string $name
	 * @return boolean
	 */
	public function addAccessName($name)
	{
		$name = $this->_encode((string) $name);

		return $this->makeQuery(
			'INSERT INTO ACCESSNAME (ID_DB, NAME) VALUES (1, '.$this->_quote($name).')'
		);
	}

	/**
	 * Добавить устройство.
	 *
	 * @param array $data
	 * @return boolean
	 */
	public function addDevice($data)
	{
		$netaddr = $this->_encode(Arr::get($data, 'NETADDR', ''));
		$name = $this->_encode(Arr::get($data, 'NAME', ''));
		$id_server = (int) Arr::get($data, 'ID_SERVER', 0);
		$active = (int) Arr::get($data, 'ACTIVE', 0);

		$sql = 'INSERT INTO DEVICE (ID_SERVER, NETADDR, NAME, "ACTIVE") VALUES ('.
			$id_server.', '.
			$this->_quote($netaddr).', '.
			$this->_quote($name).', '.
			$active.')';

		if ( ! $this->makeQuery($sql))
			return FALSE;

		// Получаем ID только что добавленного устройства.
		try
		{
			$query = DB::query(
				Database::SELECT,
				'SELECT MAX(ID_DEV) AS last_id FROM DEVICE WHERE ID_SERVER = '.$id_server
			)
				->execute($this->_db())
				->as_array();
		}
		catch (Exception $e)
		{
			$this->mess = $e->getMessage();
			Log::instance()->add(Log::ERROR, 'Не удалось получить ID нового устройства: '.$this->mess);
			return FALSE;
		}

		$last_id = NULL;

		if ( ! empty($query))
		{
			$row = $query[0];
			$last_id = Arr::get($row, 'LAST_ID', Arr::get($row, 'last_id'));
		}

		if ($last_id === NULL)
		{
			$this->mess = 'Не удалось определить ID нового устройства.';
			return FALSE;
		}

		// Для контроллера создаются две двери.
		$door_names = array(
			'Дверь '.$last_id.' (1)',
			'Дверь '.$last_id.' (2)',
		);

		foreach ($door_names as $door_name)
		{
			$door_name = $this->_encode($door_name);
			$door_sql = 'INSERT INTO DEVICE (ID_SERVER, NETADDR, NAME, "ACTIVE") VALUES ('.
				$id_server.', '.
				$this->_quote($netaddr).', '.
				$this->_quote($door_name).', '.
				$active.')';

			if ( ! $this->makeQuery($door_sql))
			{
				return FALSE;
			}
		}

		return TRUE;
	}

	/**
	 * Обновить устройство.
	 *
	 * @param integer $id
	 * @param array $data
	 * @return boolean
	 */
	public function updateDevice($id, $data)
	{
		$netaddr = $this->_encode(Arr::get($data, 'NETADDR', ''));
		$name = $this->_encode(Arr::get($data, 'NAME', ''));

		$sql = 'UPDATE DEVICE SET '.
			'ID_SERVER = '.(int) Arr::get($data, 'ID_SERVER', 0).', '.
			'NETADDR = '.$this->_quote($netaddr).', '.
			'NAME = '.$this->_quote($name).', '.
			'INTERVAL = '.(int) Arr::get($data, 'INTERVAL', 0).', '.
			'DSS1 = '.(int) Arr::get($data, 'DSS1', 0).', '.
			'DSS2 = '.(int) Arr::get($data, 'DSS2', 0).', '.
			'FLAG = '.(int) Arr::get($data, 'FLAG', 0).', '.
			'ID_PLAN = '.(int) Arr::get($data, 'ID_PLAN', 0).', '.
			'POS_X = '.(int) Arr::get($data, 'POS_X', 0).', '.
			'POS_Y = '.(int) Arr::get($data, 'POS_Y', 0).', '.
			'PSW = '.$this->_quote($this->_encode(Arr::get($data, 'PSW', ''))).', '.
			'"ACTIVE" = '.(int) Arr::get($data, 'ACTIVE', 0).', '.
			'CONFIG = '.$this->_quote($this->_encode(Arr::get($data, 'CONFIG', ''))).', '.
			'PARAM = '.$this->_quote($this->_encode(Arr::get($data, 'PARAM', ''))).', '.
			'TAGNAME = '.$this->_quote($this->_encode(Arr::get($data, 'TAGNAME', ''))).' '.
			'WHERE ID_DEV = '.(int) $id;

		return $this->makeQuery($sql);
	}

	/**
	 * Получить устройство по ID.
	 *
	 * @param integer $id_dev
	 * @return array|null
	 */
	public function getDeviceById($id_dev)
	{
		$sql = 'SELECT ID_DEV, ID_SERVER, NETADDR, NAME, INTERVAL, DSS1, DSS2, FLAG, '.
			'ID_PLAN, POS_X, POS_Y, PSW, "ACTIVE", CONFIG, PARAM, TAGNAME, ID_READER '.
			'FROM DEVICE WHERE ID_DEV = '.(int) $id_dev;

		try
		{
			$result = DB::query(Database::SELECT, $sql)
				->execute($this->_db())
				->as_array();

			return ! empty($result) ? $result[0] : NULL;
		}
		catch (Exception $e)
		{
			$this->mess = $e->getMessage();
			Log::instance()->add(Log::ERROR, 'Ошибка получения устройства: '.$this->mess);
			return NULL;
		}
	}

	/**
	 * Удалить устройство.
	 *
	 * @param integer $id_dev
	 * @return boolean
	 */
	public function deleteDevice($id_dev)
	{
		return $this->makeQuery('DELETE FROM DEVICE WHERE ID_DEV = '.(int) $id_dev);
	}

	/**
	 * Получить список устройств.
	 *
	 * @return array
	 */
	public function getDevices()
	{
		try
		{
			return DB::query(
				Database::SELECT,
				'SELECT ID_DEV, ID_SERVER, NETADDR, NAME, "ACTIVE" FROM DEVICE'
			)
				->execute($this->_db())
				->as_array();
		}
		catch (Exception $e)
		{
			$this->mess = $e->getMessage();
			Log::instance()->add(Log::ERROR, 'Ошибка получения списка устройств: '.$this->mess);
			return array();
		}
	}

	/**
	 * Подключение к БД FB.
	 *
	 * @return Database
	 */
	protected function _db()
	{
		return Database::instance($this->_connectName);
	}

	/**
	 * Перекодировать строку для БД (WIN1251).
	 *
	 * @param string $value
	 * @return string
	 */
	protected function _encode($value)
	{
		$encoded = iconv('UTF-8', 'windows-1251//TRANSLIT//IGNORE', (string) $value);

		return ($encoded === FALSE) ? (string) $value : $encoded;
	}

	/**
	 * Экранировать строковое значение для Firebird SQL.
	 *
	 * PDO::quote() у ODBC-драйвера Firebird возвращает пустую строку,
	 * поэтому используем штатное удвоение апострофа.
	 *
	 * @param string $value
	 * @return string
	 */
	protected function _quote($value)
	{
		return "'".str_replace("'", "''", (string) $value)."'";
	}

	/**
	 * Проверить допустимость имени SQL-объекта.
	 *
	 * @param string $name
	 * @return boolean
	 */
	protected function _isValidObjectName($name)
	{
		return is_string($name) && preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $name);
	}

	/**
	 * Путь к SQL-скрипту.
	 *
	 * @param string $name
	 * @param boolean $data
	 * @return string
	 */
	protected function _scriptPath($name, $data = FALSE)
	{
		return MODPATH.'setup/config/sql/'.($data ? 'data/' : '').$name.'.sql';
	}

	/**
	 * Выполнить SQL-скрипт через isql.exe.
	 *
	 * @param string $script_path
	 * @return boolean
	 */
	protected function _runIsql($script_path)
	{
		$isql_path = Kohana::$config->load('setup')->get('isql_path', '');

		if ( ! $isql_path OR ! is_file($isql_path))
		{
			$this->mess = 'Не найден isql.exe: '.$isql_path;
			return FALSE;
		}

		$database_config = Kohana::$config->load('database')->get($this->_connectName, array());
		$connection = Arr::get($database_config, 'connection', array());
		$username = Arr::get($connection, 'username', 'SYSDBA');
		$password = Arr::get($connection, 'password', '');

		$database = $this->serverIP.'/'.$this->serverPort.':'.$this->db_path;

		$command = escapeshellarg($isql_path).
			' '.escapeshellarg($database).
			' -user '.escapeshellarg($username).
			' -pass '.escapeshellarg($password).
			' -i '.escapeshellarg($script_path).
			' 2>&1';

		$encoded_command = iconv('UTF-8', 'CP1251//IGNORE', $command);

		if ($encoded_command !== FALSE)
		{
			$command = $encoded_command;
		}

		$output = array();
		$exit_code = 0;

		exec($command, $output, $exit_code);

		$output_text = iconv('CP1251', 'UTF-8//IGNORE', implode("\n", $output));

		if ($output_text === FALSE)
		{
			$output_text = implode("\n", $output);
		}

		Log::instance()->add(Log::DEBUG, 'isql: скрипт '.$script_path);
		Log::instance()->add(Log::DEBUG, 'Результат isql (код '.$exit_code.'): '.$output_text);

		$has_sql_error = (
			stripos($output_text, 'Statement failed') !== FALSE
			OR stripos($output_text, 'SQL error code') !== FALSE
			OR stripos($output_text, 'Dynamic SQL Error') !== FALSE
		);

		if ($exit_code !== 0 OR $has_sql_error)
		{
			$this->mess = trim($output_text) ?: 'isql завершился с кодом '.$exit_code;
			return FALSE;
		}

		return TRUE;
	}
}
