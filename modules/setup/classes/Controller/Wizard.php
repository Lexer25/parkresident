<?php defined('SYSPATH') or die('No direct script access.');

/**
 * Мастер настройки интеграции.
 *
 * @package    ParkResident/Setup
 * @category   Controller
 * @author     Artonit
 * @copyright  (c) 2025 Artonit Team
 * @license    http://artonit/ru
 */
class Controller_Wizard extends Controller_SetupBase {

	protected $_post_actions = array(
		'addaccessname',
		'saveserver',
		'deleteserver',
		'savedevice',
		'deletedevice',
		'cvs',
	);

	public function action_index()
	{
		$db = Model::factory('Parkdb');

		$content = View::factory('setup/wizard', array(
			'showServers'     => $db->checkTableIsPresent('SERVER'),
			'showDevices'     => $db->checkTableIsPresent('DEVICE'),
			'showAccessLevel' => (
				$db->checkTableIsPresent('HL_PARKING')
				AND $db->checkTableIsPresent('HL_PLACE')
				AND $db->checkTableIsPresent('ACCESSNAME')
			),
		));

		$this->template->content = $content;
	}

	/**
	 * Добавить категорию доступа.
	 */
	public function action_addAccessname()
	{
		$name = trim((string) Arr::get($_POST, 'name', ''));

		if ($name === '')
		{
			$this->flash(array('Введите название категории доступа.'), array());
			$this->redirect('wizard');
		}

		try
		{
			$exists = ! Model_wizard::checkAccessNameIsPresent($name);
		}
		catch (Exception $e)
		{
			$this->flash(array('Не удалось проверить категорию доступа: '.$e->getMessage()), array());
			$this->redirect('wizard');
		}

		if ($exists)
		{
			$this->flash(array('Категория доступа «'.$name.'» уже существует.'), array());
			$this->redirect('wizard');
		}

		$parkdb = Model::factory('Parkdb');

		if ($parkdb->addAccessName($name))
		{
			$this->flash(array(), array('Категория доступа добавлена.'));
		}
		else
		{
			$this->flash(array('Ошибка добавления категории доступа: '.$parkdb->mess), array());
		}

		$this->redirect('wizard');
	}

	public function action_addServer()
	{
		$content = View::factory('setup/server_add_form', array());
		$this->template->content = $content;
	}

	public function action_saveServer()
	{
		$id_server = (int) Arr::get($_POST, 'id_server', 0);
		$redirect = $id_server
			? 'wizard/editServer/'.$id_server
			: 'wizard/addServer';

		$post = Validation::factory($_POST)
			->rule('name', 'not_empty')
			->rule('ip', 'not_empty')
			->rule('ip', 'ip')
			->rule('port', 'not_empty')
			->rule('port', 'digit')
			->rule('active', 'not_empty')
			->rule('active', 'in_array', array(':value', array('0', '1')));

		if ( ! $post->check())
		{
			$this->flash(array('Проверьте данные: '.implode(', ', $post->errors('validation'))), array());
			$this->redirect($redirect);
		}

		if (trim((string) Arr::get($_POST, 'name', '')) === '')
		{
			$this->flash(array('Введите имя сервера.'), array());
			$this->redirect($redirect);
		}

		$port = (int) Arr::get($_POST, 'port', 0);

		if ($port < 1 OR $port > 65535)
		{
			$this->flash(array('Порт должен быть в диапазоне 1–65535.'), array());
			$this->redirect($redirect);
		}

		$ip = ip2long((string) Arr::get($_POST, 'ip', ''));

		if ($ip === FALSE)
		{
			$this->flash(array('Некорректный IP-адрес.'), array());
			$this->redirect($redirect);
		}

		$data = array(
			'ID_DB'  => 1,
			'NAME'   => trim((string) Arr::get($_POST, 'name', '')),
			'IP'     => $ip,
			'PORT'   => $port,
			'ACTIVE' => (int) Arr::get($_POST, 'active', 0),
		);

		$parkdb = Model::factory('Parkdb');

		if ($id_server)
		{
			$result = $parkdb->updateServer($id_server, $data);
			$action = 'обновления';
		}
		else
		{
			$result = $parkdb->addServer($data);
			$action = 'добавления';
		}

		if ($result)
		{
			$this->flash(array(), array('Сервер сохранён.'));
		}
		else
		{
			$this->flash(array('Ошибка '.$action.' сервера: '.$parkdb->mess), array());
		}

		$this->redirect('wizard');
	}

	public function action_editServer()
	{
		$id_server = (int) $this->request->param('id');

		if ( ! $id_server)
		{
			$this->redirect('wizard');
		}

		$parkdb = Model::factory('Parkdb');
		$server = $parkdb->getServerById($id_server);

		if ( ! $server)
		{
			$this->flash(array('Сервер не найден.'), array());
			$this->redirect('wizard');
		}

		$server['NAME'] = $this->_decode($server['NAME']);

		$content = View::factory('setup/server_edit_form', array(
			'server' => $server,
		));

		$this->template->content = $content;
	}

	public function action_deleteServer()
	{
		$id_server = (int) $this->request->param('id');

		if ( ! $id_server)
		{
			$this->redirect('wizard');
		}

		$parkdb = Model::factory('Parkdb');

		if ($parkdb->deleteServer($id_server))
		{
			$this->flash(array(), array('Сервер удалён.'));
		}
		else
		{
			$this->flash(array('Ошибка удаления сервера: '.$parkdb->mess), array());
		}

		$this->redirect('wizard');
	}

	public function action_addDevice()
	{
		$parkdb = Model::factory('Parkdb');
		$servers = $parkdb->getServers();

		$content = View::factory('setup/device_add_form', array(
			'servers' => $servers,
		));

		$this->template->content = $content;
	}

	public function action_saveDevice()
	{
		$id_dev = (int) Arr::get($_POST, 'id_dev', 0);
		$redirect = $id_dev
			? 'wizard/editDevice/'.$id_dev
			: 'wizard/addDevice';

		$post = Validation::factory($_POST)
			->rule('NAME', 'not_empty')
			->rule('ID_SERVER', 'not_empty')
			->rule('ID_SERVER', 'digit')
			->rule('NETADDR', 'not_empty')
			->rule('NETADDR', 'ip')
			->rule('ACTIVE', 'not_empty')
			->rule('ACTIVE', 'in_array', array(':value', array('0', '1')))
			->rule('id_dev', 'digit');

		if ( ! $post->check())
		{
			$this->flash(array('Проверьте данные: '.implode(', ', $post->errors('validation'))), array());
			$this->redirect($redirect);
		}

		if (trim((string) Arr::get($_POST, 'NAME', '')) === '')
		{
			$this->flash(array('Введите название устройства.'), array());
			$this->redirect($redirect);
		}

		$data = array(
			'ID_SERVER' => (int) Arr::get($_POST, 'ID_SERVER', 0),
			'NAME'      => trim((string) Arr::get($_POST, 'NAME', '')),
			'ACTIVE'    => (int) Arr::get($_POST, 'ACTIVE', 0),
			'NETADDR'   => trim((string) Arr::get($_POST, 'NETADDR', '')),
			'INTERVAL'  => (int) Arr::get($_POST, 'INTERVAL', 0),
			'DSS1'      => (int) Arr::get($_POST, 'DSS1', 0),
			'DSS2'      => (int) Arr::get($_POST, 'DSS2', 0),
			'FLAG'      => (int) Arr::get($_POST, 'FLAG', 0),
			'ID_PLAN'   => (int) Arr::get($_POST, 'ID_PLAN', 0),
			'POS_X'     => (int) Arr::get($_POST, 'POS_X', 0),
			'POS_Y'     => (int) Arr::get($_POST, 'POS_Y', 0),
			'PSW'       => (string) Arr::get($_POST, 'PSW', ''),
			'CONFIG'    => (string) Arr::get($_POST, 'CONFIG', ''),
			'PARAM'     => (string) Arr::get($_POST, 'PARAM', ''),
			'TAGNAME'   => (string) Arr::get($_POST, 'TAGNAME', ''),
		);

		$parkdb = Model::factory('Parkdb');

		if ($id_dev)
		{
			$result = $parkdb->updateDevice($id_dev, $data);
			$action = 'обновления';
		}
		else
		{
			$result = $parkdb->addDevice($data);
			$action = 'добавления';
		}

		if ($result)
		{
			$this->flash(array(), array('Устройство сохранено.'));
		}
		else
		{
			$this->flash(array('Ошибка '.$action.' устройства: '.$parkdb->mess), array());
		}

		$this->redirect('wizard');
	}

	public function action_editDevice()
	{
		$id_dev = (int) $this->request->param('id');

		if ( ! $id_dev)
		{
			$this->redirect('wizard');
		}

		$parkdb = Model::factory('Parkdb');
		$device = $parkdb->getDeviceById($id_dev);

		if ( ! $device)
		{
			$this->flash(array('Устройство не найдено.'), array());
			$this->redirect('wizard');
		}

		foreach (array('NETADDR', 'NAME', 'PSW', 'CONFIG', 'PARAM', 'TAGNAME') as $field)
		{
			if (array_key_exists($field, $device))
			{
				$device[$field] = $this->_decode($device[$field]);
			}
		}

		$servers = $parkdb->getServers();

		$content = View::factory('setup/device_edit_form', array(
			'device'  => $device,
			'servers' => $servers,
		));

		$this->template->content = $content;
	}

	public function action_deleteDevice()
	{
		$id_dev = (int) $this->request->param('id');

		if ( ! $id_dev)
		{
			$this->redirect('wizard');
		}

		$parkdb = Model::factory('Parkdb');

		if ($parkdb->deleteDevice($id_dev))
		{
			$this->flash(array(), array('Устройство удалено.'));
		}
		else
		{
			$this->flash(array('Ошибка удаления устройства: '.$parkdb->mess), array());
		}

		$this->redirect('wizard');
	}

	/**
	 * Сохранить параметр HL_SETTING, отправленный из формы.
	 */
	public function action_cvs()
	{
		$setting = new Setting();
		$setting->update(
			Arr::get($_POST, 'name'),
			Arr::get($_POST, 'value', 0),
			Arr::get($_POST, 'type')
		);

		$this->redirect_back('wizard');
	}

	/**
	 * Перекодировать строку из БД (WIN1251) в UTF-8.
	 *
	 * @param string $value
	 * @return string
	 */
	protected function _decode($value)
	{
		if ($value === NULL)
			return '';

		$decoded = iconv('windows-1251', 'UTF-8//IGNORE', (string) $value);

		return ($decoded === FALSE) ? (string) $value : $decoded;
	}
}
