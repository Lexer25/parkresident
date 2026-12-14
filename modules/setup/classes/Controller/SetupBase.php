<?php defined('SYSPATH') or die('No direct script access.');

/**
 * Базовый контроллер модуля настройки.
 *
 * Проверяет авторизацию, CSRF-токен и допустимость HTTP-метода.
 */
abstract class Controller_SetupBase extends Controller_Template {

	public $template = 'template';

	/**
	 * Действия, которые должны вызываться только через POST.
	 * @var array
	 */
	protected $_post_actions = array();

	public function before()
	{
		parent::before();

		$session = Session::instance();

		if (Kohana::$config->load('setup')->get('require_auth', TRUE))
		{
			$logged_in = FALSE;

			try
			{
				$logged_in = Auth::instance()->logged_in();
			}
			catch (Exception $e)
			{
				Log::instance()->add(Log::ERROR, 'Ошибка проверки авторизации: '.$e->getMessage());
			}

			if ( ! $logged_in)
			{
				$session->set('e_mess', array('Требуется авторизация. Войдите в систему и повторите попытку.'));
				$this->redirect('/');
			}
		}

		$method = strtoupper($this->request->method());
		$action = strtolower($this->request->action());

		if (in_array($action, $this->_post_actions, TRUE) AND $method !== 'POST')
		{
			throw HTTP_Exception::factory(405, 'Метод :method не поддерживается для действия :action.', array(
				':method' => $method,
				':action' => $this->request->action(),
			));
		}

		if ($method === 'POST')
		{
			$token = (string) Arr::get($_POST, 'csrf', '');

			if ( ! Security::check($token))
			{
				throw HTTP_Exception::factory(400, 'Неверный CSRF-токен. Обновите страницу и повторите действие.');
			}
		}
	}

	/**
	 * Записывает сообщения для вывода через application/views/alert_line.php
	 *
	 * @param array $errors
	 * @param array $success
	 */
	protected function flash($errors = array(), $success = array())
	{
		$session = Session::instance();

		if ( ! empty($errors))
		{
			$clean = array();
			foreach ($errors as $message)
			{
				$clean[] = HTML::chars($message);
			}
			$session->set('e_mess', $clean);
		}

		if ( ! empty($success))
		{
			$clean = array();
			foreach ($success as $message)
			{
				$clean[] = HTML::chars($message);
			}
			$session->set('ok_mess', $clean);
		}
	}

	/**
	 * Возврат на предыдущую страницу только если Referer принадлежит текущему хосту.
	 *
	 * @param string $fallback
	 */
	protected function redirect_back($fallback = 'wizard')
	{
		$referrer = Request::initial()->referrer();

		if ($referrer)
		{
			$referrer_host = parse_url($referrer, PHP_URL_HOST);
			$current_host = Arr::get($_SERVER, 'HTTP_HOST');

			if ($current_host)
			{
				$current_host = parse_url('http://'.$current_host, PHP_URL_HOST);
			}

			if ($referrer_host AND $current_host AND strcasecmp($referrer_host, $current_host) === 0)
			{
				$this->redirect($referrer);
			}
		}

		$this->redirect($fallback);
	}
}
