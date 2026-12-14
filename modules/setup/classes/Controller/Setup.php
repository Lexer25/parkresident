<?php defined('SYSPATH') or die('No direct script access.');

/**
 * Точка входа в модуль настройки.
 *
 * Основные страницы — Checkdb и Wizard. Контроллер оставлен для совместимости
 * со старыми ссылками.
 *
 * @package    ParkResident/Setup
 * @category   Controller
 * @author     Artonit
 * @copyright  (c) 2025 Artonit Team
 * @license    http://artonit/ru
 */
class Controller_Setup extends Controller_SetupBase {

	public function action_index()
	{
		$this->redirect('checkdb');
	}
}
