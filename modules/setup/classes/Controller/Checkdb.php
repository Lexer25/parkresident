<?php defined('SYSPATH') or die('No direct script access.');

/**
 * Проверка и установка таблиц/процедур базы данных СКУД.
 *
 * @package    ParkResident/Setup
 * @category   Controller
 * @author     Artonit
 * @copyright  (c) 2025 Artonit Team
 * @license    http://artonit/ru
 */
class Controller_Checkdb extends Controller_SetupBase {

	/**
	 * Порядок важен для внешних ключей:
	 * HL_GARAGE ссылается на HL_PLACE, поэтому создаётся после неё.
	 */
	public $tableList = array(
		'HL_EVENTCODE',
		'HL_EVENTS',
		'HL_GARAGENAME',
		'HL_ORGACCESS',
		'HL_RESIDENT',
		'HL_INSIDE',
		'HL_MESSAGES',
		'HL_PARKING',
		'HL_PLACE',
		'HL_GARAGE',
		'HL_PARAM',
		'HL_SETTING',
		'SERVER'
	);

	public $procedureList = array(
		'HL_UPDATE_GARAGE_NAME',
		'VALIDATEPASS_HL_PARKING',
		'VALIDATEPASS_HL_PARKING_2',
		'VALIDATEPASS_HL_PARKING_3',
		'REGISTERPASS_HL_2'
	);

	public $dataList = array(
		'HL_EVENTCODE',
		'HL_MESSAGES',
		'HL_RESIDENT'
	);

	public $triggerList = array(
		'EVENTS_PARKING_HL'
	);

	/**
	 * Все действия, изменяющие состояние, выполняются только POST.
	 * @var array
	 */
	protected $_post_actions = array('worker');

	public function action_index()
	{
		$db = Model::factory('Parkdb');

		$tableListCheck = array();
		foreach ($this->tableList as $table)
		{
			$tableListCheck[$table] = $db->checkTableIsPresent($table);
		}

		$procedureListCheck = array();
		foreach ($this->procedureList as $procedure)
		{
			$procedureListCheck[$procedure] = $db->checkProcedureIsPresent($procedure);
		}

		$triggerListCheck = array();
		foreach ($this->triggerList as $trigger)
		{
			$triggerListCheck[$trigger] = $db->checkTriggerIsPresent($trigger);
		}

		$tableScriptList = array();
		foreach ($this->tableList as $table)
		{
			$tableScriptList[$table] = $db->hasScript($table);
		}

		$dataScriptList = array();
		foreach ($this->dataList as $table)
		{
			$dataScriptList[$table] = $db->hasScript($table, TRUE);
		}

		$content = View::factory('setup/TableList', array(
			'parkdb'            => $db,
			'about'             => $db->aboutDB('fb'),
			'tableList'         => $this->tableList,
			'tableListCheck'    => $tableListCheck,
			'tableScriptList'   => $tableScriptList,
			'procedureList'     => $this->procedureList,
			'procedureListCheck'=> $procedureListCheck,
			'triggerList'       => $this->triggerList,
			'triggerListCheck'  => $triggerListCheck,
			'dataList'          => $this->dataList,
			'dataScriptList'    => $dataScriptList,
		));

		$this->template->content = $content;
	}

	public function action_worker()
	{
		$parkDB = Model::factory('Parkdb');

		// Удалить все объекты модуля.
		if (Arr::get($_POST, 'delAllTable'))
		{
			$errors = array();
			$success = array();

			// Сначала триггеры.
			foreach ($this->triggerList as $trigger)
			{
				if ( ! $parkDB->checkTriggerIsPresent($trigger))
					continue;

				if ( ! $parkDB->delTrigger($trigger))
				{
					$errors[] = 'Триггер '.$trigger.': '.$parkDB->mess;
				}
			}

			// Затем процедуры.
			foreach (array_reverse($this->procedureList) as $procedure)
			{
				if ( ! $parkDB->checkProcedureIsPresent($procedure))
					continue;

				if ( ! $parkDB->delProcedure($procedure))
				{
					$errors[] = 'Процедура '.$procedure.': '.$parkDB->mess;
				}
			}

			// Затем таблицы в обратном порядке.
			foreach (array_reverse($this->tableList) as $table)
			{
				if ( ! $parkDB->checkTableIsPresent($table))
					continue;

				if ( ! $parkDB->delTable($table))
				{
					$errors[] = 'Таблица '.$table.': '.$parkDB->mess;
				}
			}

			// Генераторы. Если таблицу удалить не удалось, её генератор не трогаем.
			foreach ($this->tableList as $table)
			{
				if ($parkDB->checkTableIsPresent($table))
					continue;

				if ( ! $parkDB->checkGeneratorIsPresent($table))
					continue;

				if ( ! $parkDB->delGenerator($table))
				{
					$errors[] = 'Генератор GEN_'.$table.'_ID: '.$parkDB->mess;
				}
			}

			if (empty($errors))
			{
				$success[] = 'Все объекты модуля удалены.';
			}

			$this->flash($errors, $success);
			$this->redirect('checkdb');
		}

		// Добавить все отсутствующие таблицы, процедуры и триггеры.
		if (Arr::get($_POST, 'addAllTable'))
		{
			$errors = array();
			$success = array();

			foreach ($this->tableList as $table)
			{
				if ($parkDB->checkTableIsPresent($table))
					continue;

				if ( ! $parkDB->hasScript($table))
				{
					$errors[] = 'Для таблицы '.$table.' нет SQL-скрипта.';
					continue;
				}

				if ($parkDB->addTable($table))
				{
					$success[] = 'Таблица '.$table.' создана.';
				}
				else
				{
					$errors[] = 'Таблица '.$table.': '.$parkDB->mess;
				}
			}

			foreach ($this->procedureList as $procedure)
			{
				if ($parkDB->checkProcedureIsPresent($procedure))
					continue;

				if ( ! $parkDB->hasScript($procedure))
				{
					$errors[] = 'Для процедуры '.$procedure.' нет SQL-скрипта.';
					continue;
				}

				if ($parkDB->addProcedure($procedure))
				{
					$success[] = 'Процедура '.$procedure.' создана.';
				}
				else
				{
					$errors[] = 'Процедура '.$procedure.': '.$parkDB->mess;
				}
			}

			foreach ($this->triggerList as $trigger)
			{
				if ($parkDB->checkTriggerIsPresent($trigger))
					continue;

				if ( ! $parkDB->hasScript($trigger))
				{
					$errors[] = 'Для триггера '.$trigger.' нет SQL-скрипта.';
					continue;
				}

				if ($parkDB->addTrigger($trigger))
				{
					$success[] = 'Триггер '.$trigger.' создан.';
				}
				else
				{
					$errors[] = 'Триггер '.$trigger.': '.$parkDB->mess;
				}
			}

			$this->flash($errors, $success);
			$this->redirect('checkdb');
		}

		// Добавить одну таблицу.
		if ($table = Arr::get($_POST, 'addTable'))
		{
			$this->validate_table($table);

			if ($parkDB->checkTableIsPresent($table))
			{
				$this->flash(array('Таблица '.$table.' уже существует.'), array());
				$this->redirect('checkdb');
			}

			if ( ! $parkDB->hasScript($table))
			{
				$this->flash(array('Для таблицы '.$table.' нет SQL-скрипта.'), array());
				$this->redirect('checkdb');
			}

			if ($parkDB->addTable($table))
			{
				$this->flash(array(), array('Таблица '.$table.' создана.'));
			}
			else
			{
				$this->flash(array('Таблица '.$table.': '.$parkDB->mess), array());
			}

			$this->redirect('checkdb');
		}

		// Удалить одну таблицу.
		if ($table = Arr::get($_POST, 'delTable'))
		{
			$this->validate_table($table);

			if ( ! $parkDB->checkTableIsPresent($table))
			{
				$this->flash(array('Таблица '.$table.' не существует.'), array());
				$this->redirect('checkdb');
			}

			if ( $parkDB->delTable($table))
			{
				$messages = array();
				$errors = array();

				if ($parkDB->checkGeneratorIsPresent($table))
				{
					if ( ! $parkDB->delGenerator($table))
					{
						$errors[] = 'Генератор GEN_'.$table.'_ID: '.$parkDB->mess;
					}
				}

				if (empty($errors))
				{
					$messages[] = 'Таблица '.$table.' удалена.';
				}

				$this->flash($errors, $messages);
			}
			else
			{
				$this->flash(array('Таблица '.$table.': '.$parkDB->mess), array());
			}

			$this->redirect('checkdb');
		}

		// Добавить одну процедуру.
		if ($procedure = Arr::get($_POST, 'addProcedure'))
		{
			$this->validate_procedure($procedure);

			if ($parkDB->checkProcedureIsPresent($procedure))
			{
				$this->flash(array('Процедура '.$procedure.' уже существует.'), array());
				$this->redirect('checkdb');
			}

			if ( ! $parkDB->hasScript($procedure))
			{
				$this->flash(array('Для процедуры '.$procedure.' нет SQL-скрипта.'), array());
				$this->redirect('checkdb');
			}

			if ($parkDB->addProcedure($procedure))
			{
				$this->flash(array(), array('Процедура '.$procedure.' создана.'));
			}
			else
			{
				$this->flash(array('Процедура '.$procedure.': '.$parkDB->mess), array());
			}

			$this->redirect('checkdb');
		}

		// Удалить одну процедуру.
		if ($procedure = Arr::get($_POST, 'delProcedure'))
		{
			$this->validate_procedure($procedure);

			if ( ! $parkDB->checkProcedureIsPresent($procedure))
			{
				$this->flash(array('Процедура '.$procedure.' не существует.'), array());
				$this->redirect('checkdb');
			}

			if ($parkDB->delProcedure($procedure))
			{
				$this->flash(array(), array('Процедура '.$procedure.' удалена.'));
			}
			else
			{
				$this->flash(array('Процедура '.$procedure.': '.$parkDB->mess), array());
			}

			$this->redirect('checkdb');
		}

		// Добавить один триггер.
		if ($trigger = Arr::get($_POST, 'addTrigger'))
		{
			$this->validate_trigger($trigger);

			if ($parkDB->checkTriggerIsPresent($trigger))
			{
				$this->flash(array('Триггер '.$trigger.' уже существует.'), array());
				$this->redirect('checkdb');
			}

			if ( ! $parkDB->hasScript($trigger))
			{
				$this->flash(array('Для триггера '.$trigger.' нет SQL-скрипта.'), array());
				$this->redirect('checkdb');
			}

			if ($parkDB->addTrigger($trigger))
			{
				$this->flash(array(), array('Триггер '.$trigger.' создан.'));
			}
			else
			{
				$this->flash(array('Триггер '.$trigger.': '.$parkDB->mess), array());
			}

			$this->redirect('checkdb');
		}

		// Удалить один триггер.
		if ($trigger = Arr::get($_POST, 'delTrigger'))
		{
			$this->validate_trigger($trigger);

			if ( ! $parkDB->checkTriggerIsPresent($trigger))
			{
				$this->flash(array('Триггер '.$trigger.' не существует.'), array());
				$this->redirect('checkdb');
			}

			if ($parkDB->delTrigger($trigger))
			{
				$this->flash(array(), array('Триггер '.$trigger.' удалён.'));
			}
			else
			{
				$this->flash(array('Триггер '.$trigger.': '.$parkDB->mess), array());
			}

			$this->redirect('checkdb');
		}

		// Удалить данные таблицы.
		if ($table = Arr::get($_POST, 'delTableData'))
		{
			$this->validate_data_table($table);

			if ( ! $parkDB->checkTableIsPresent($table))
			{
				$this->flash(array('Таблица '.$table.' не существует.'), array());
				$this->redirect('checkdb');
			}

			if ($parkDB->delTableData($table))
			{
				$this->flash(array(), array('Данные таблицы '.$table.' удалены.'));
			}
			else
			{
				$this->flash(array('Таблица '.$table.': '.$parkDB->mess), array());
			}

			$this->redirect('checkdb');
		}

		// Загрузить данные таблицы.
		if ($table = Arr::get($_POST, 'addTableData'))
		{
			$this->validate_data_table($table);

			if ( ! $parkDB->checkTableIsPresent($table))
			{
				$this->flash(array('Таблица '.$table.' не существует.'), array());
				$this->redirect('checkdb');
			}

			if ( ! $parkDB->hasScript($table, TRUE))
			{
				$this->flash(array('Для таблицы '.$table.' нет скрипта данных.'), array());
				$this->redirect('checkdb');
			}

			if ($parkDB->addTableData($table))
			{
				$this->flash(array(), array('Данные таблицы '.$table.' загружены.'));
			}
			else
			{
				$this->flash(array('Таблица '.$table.': '.$parkDB->mess), array());
			}

			$this->redirect('checkdb');
		}

		$this->redirect('checkdb');
	}

	/**
	 * Проверить имя таблицы по белому списку.
	 *
	 * @param string $table
	 */
	protected function validate_table($table)
	{
		$table = (string) $table;

		if ( ! in_array($table, $this->tableList, TRUE))
		{
			$this->flash(array('Недопустимое имя таблицы.'), array());
			$this->redirect('checkdb');
		}
	}

	/**
	 * Проверить имя процедуры по белому списку.
	 *
	 * @param string $procedure
	 */
	protected function validate_procedure($procedure)
	{
		$procedure = (string) $procedure;

		if ( ! in_array($procedure, $this->procedureList, TRUE))
		{
			$this->flash(array('Недопустимое имя процедуры.'), array());
			$this->redirect('checkdb');
		}
	}

	/**
	 * Проверить имя триггера по белому списку.
	 *
	 * @param string $trigger
	 */
	protected function validate_trigger($trigger)
	{
		$trigger = (string) $trigger;

		if ( ! in_array($trigger, $this->triggerList, TRUE))
		{
			$this->flash(array('Недопустимое имя триггера.'), array());
			$this->redirect('checkdb');
		}
	}

	/**
	 * Проверить, что таблица входит в список таблиц с данными.
	 *
	 * @param string $table
	 */
	protected function validate_data_table($table)
	{
		$table = (string) $table;

		if ( ! in_array($table, $this->dataList, TRUE))
		{
			$this->flash(array('Для этой таблицы загрузка/очистка данных не предусмотрена.'), array());
			$this->redirect('checkdb');
		}
	}
}
