<?php defined('SYSPATH') or die('No direct script access.');
/**
 * Панель управления: сводная статистика по парковочной системе.
 *
 * @package    ParkResident/Dashboard
 * @category   Controller
 * @author     Artonit
 * @copyright  (c) 2025 Artonit Team
 * @license    http://artonit/ru
 */
class Controller_Dashboard extends Controller_Template {

	public $template = 'template';

	public function before()
	{
		parent::before();

		if ( ! empty($_POST))
		{
			$username = Arr::get($_POST, 'username');
			$password = Arr::get($_POST, 'password');

			if (Auth::instance()->login($username, $password))
			{
				$user = Auth::instance()->get_user();
			}
		}

		I18n::load('rubic');
	}

	public function action_index()
	{
		$_SESSION['menu_active'] = 'Dashboard/index';

		$model = Model::factory('Dashboard');

		$content = View::factory('dashboard/index', array(
			'stat'     => $model->getStat(),
			'parkings' => $model->getParkingStat(),
		));

		$this->template->content = $content;
	}

}
