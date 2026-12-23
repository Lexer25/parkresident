<?php defined('SYSPATH') or die('No direct script access.');
/**
* @package    ParkResident/Gate
* @category   Base
* @author     Artonit
* @copyright  (c) 2025 Artonit Team
* @license    http://artonit/ru 
 
 */

class Controller_Gate extends Controller_Template { // класс описывает въезды и вызды (ворота) для парковочных площадок
	
	
	public $template = 'template';
	public function before()
	{
			
			parent::before();
			$session = Session::instance();
			if (!empty($_POST)) {
             	$username = Arr::get($_POST, 'username');
                $password = Arr::get($_POST, 'password');
			
                if (Auth::instance()->login($username, $password)) {
                $user = Auth::instance()->get_user();
				}
			}
			//echo Debug::vars('9', $_POST, $_GET, Auth::instance()->logged_in(), $_SESSION);
			I18n::load('rubic');
			
	}
	
	
	public function action_index()// просмотр ворот и их настроек
	{
		// /gate показывает тот же список КПП, что и /gate/list. Именно сюда
		// возвращают redirect('gate') обработчики счётчиков свободных мест.
		// Раньше здесь был отладочный вывод с exit и шаблон gate/gatelist,
		// которого в модуле нет.
		$content = View::factory('gate/list', array(
			'gate_list'=>Model::factory('gates')->getAll(),
			'cvs_settings'=>Model_Cvs::load(),
		));
		$this->template->content = $content;
	}
	
	
	public function action_list()//
	{
		$id = $this->request->param('id');
		//$_SESSION['menu_active']='rubic';
		$query=Validation::factory($this->request->param());
					$query->rule('id', 'not_empty')
							->rule('id', 'digit')
							;
					if($query->check())
					{

						$id=Arr::get($query, 'id');
						
					} else 
					{
						//echo Debug::vars('75');exit;
						//$id_parking=0; // номер родительской паровки не указан. надо показывать все ЖК.
						
						$id=Model::factory('gates')->getAll();//получить список всех ворот.
						
					}
		//echo Debug::vars('106', $id);exit;
		
		$content = View::factory('gate/list', array(
			
			'gate_list'=>$id,
			'cvs_settings'=>Model_Cvs::load(),
			
		
		));
        $this->template->content = $content;
	}
	
	
	public function action_control()
	{
		//echo Debug::vars('30', $_GET, $_POST); exit;
		//echo Debug::vars('68', $_SESSION);
		
		$todo = $this->request->post('todo');
		// Без авторизации разрешена только проверка подключения к CVS.
		// Все действия, изменяющие данные, должны выполняться только после входа.
		if ($todo !== 'check_cvs' AND ! Auth::instance()->logged_in())
		{
			Session::instance()->set('e_mess', array('auth_required' => 'Для выполнения действия требуется авторизация'));
			$this->redirect('gate/list');
		}
		$_data=Validation::factory($this->request->post());
		switch ($todo){
			case 'add'://добавление новой парковки
				//$data=Validation::factory($this->request->post());
				$_data->rule('name', 'not_empty')
							;
					//==
					
					if($_data->check())
					{
						
						$entity = new Gate();
						$entity->name=Arr::get($_data, 'name');
						
						//echo Debug::vars('143', $entity);exit;
						if ($entity->add())
						{
							Session::instance()->set('ok_mess', array('ok_mess' => __(Arr::get($_data, 'add_rp_name').' добавлено успешно')));
							
						} else {
							Session::instance()->set('e_mess', array('ok_mess' => __(Arr::get($_data, 'add_rp_name').' ошибка при добавлении')));
							
						}
						
						
					} else 
					{
						//echo Debug::vars('137');exit;
						Session::instance()->set('e_mess', $_data->errors('Valid_mess'));
						
					}
				$this->redirect('gate/list');
					
					//..==
			break;
			
			case 'del'://удаление ворот
			//echo Debug::vars('162', $_POST);exit;
				$_data->rule('id', 'not_empty')
						->rule('id', 'digit')
							;
					$_data=Validation::factory($this->request->post());
				$_data->rule('id', 'not_empty')
							->rule('id', 'digit')
							;
					if($_data->check())
					{
						$entity = new Gate();
						
						$entity->id=Arr::get($_data, 'id');
						if($entity->del())
						{
							Session::instance()->set('ok_mess', array('ok_mess' => __(Arr::get($_data, 'add_rp_name').' удален успешно')));
							
						} else {
							Session::instance()->set('e_mess', array('ok_mess' => __(Arr::get($_data, 'add_rp_name').' ошибка при удалении')));
							
						}
						
						
						
					} else {
						Session::instance()->set('e_mess', $_data->errors('Valid_mess'));
						
					}
					$this->redirect('gate/list');
				
			break;
			
			case 'update'://обновление ворот
				
				//echo Debug::vars('101', $_POST); exit;
				//$data=Validation::factory($this->request->post());
				$_data=Validation::factory($this->request->post());
				$_data->rule('id', 'not_empty')
						->rule('id', 'digit')
						//->rule('name', 'not_empty')
						->rule('placenumber', 'digit')
						//->rule('placenumber', 'not_empty')
						
						;
				if($_data->check())
				{
					$entity = new Gate (Arr::get($_data, 'id'));
					
					$entity->tablo_ip = Arr::get($_data, 'tablo_ip');
					$entity->tablo_port = Arr::get($_data, 'tablo_port');
					if(Arr::get($_data, 'tablo_port') == '') $entity->tablo_port=0; 
					
					$entity->box_ip = Arr::get($_data, 'box_ip');
					$entity->box_port = Arr::get($_data, 'box_port');
					if(Arr::get($_data, 'box_port') == '') $entity->box_port=0;
					
					$entity->channel = Arr::get($_data, 'channel');
					
					$entity->id_cam = Arr::get($_data, 'id_cam');
					$entity->id_dev = Arr::get($_data, 'id_dev');
					$entity->mode = Arr::get($_data, 'mode');
					$entity->name = Arr::get($_data, 'name');
					$entity->id_parking = Arr::get($_data, 'id_parking');
					$entity->is_enter = Arr::get($_data, 'is_enter');
									
					if($entity->update())
						{
							Session::instance()->set('ok_mess', array('ok_mess' => __(Arr::get($_data, 'name').' обновлен успешно')));
							
						} else {
							Session::instance()->set('e_mess', array('ok_mess' => __(Arr::get($_data, 'name').' ошибка при обновлении')));
							
						}
						
					
				} else 
				{
					Session::instance()->set('e_mess', $_data->errors('Valid_mess'));
					
				}
				
				$this->redirect('gate/list');
			break;
			
			case 'edit'://просмотр и редакция ворот
				//echo Debug::vars('122', $_POST); exit;
				
				$_data=Validation::factory($this->request->post());
				$_data->rule('id', 'not_empty')
						->rule('id', 'digit')
				;
				if($_data->check())
				{
					//echo Debug::vars('167', $_data, Arr::get($_data, 'id_rp'));//exit;
					$entity = new Gate(Arr::get($_data, 'id'));
					//echo Debug::vars('267', $entity);exit;
					$content = View::factory('gate/edit', array(
							'info_gate'=>$entity,
							));
					$this->template->content = $content;
				} else 
				{
					//echo Debug::vars('193');exit;
					Session::instance()->set('e_mess', $_data->errors('Valid_mess'));
					$this->redirect('gate/list');
				}
			break;
			
			case 'check_count_off'://выключить счетчики свободных мест
				//echo Debug::vars('122', $_POST); exit;
		
					Model::factory('gates')->check_count_off();
					$this->redirect('gate');
			break;
			
			case 'check_count_on'://включить счетчики свободных мест
				//echo Debug::vars('122', $_POST); exit;
		
					Model::factory('gates')->check_count_on();
					$this->redirect('gate');
			break;

			case 'save_work_mode':		//сохранить параметры режима работы
				$gates = Model::factory('gates');
				$testMode = (int) $this->request->post('testMode') ? 1 : 0;
				$debug = (int) $this->request->post('debug') ? 1 : 0;

				if ($gates->setTestMode($testMode) AND $gates->setDebug($debug))
				{
					Session::instance()->set('ok_mess', array('work_mode_saved' => 'Параметры режима работы сохранены'));
				}
				else
				{
					Session::instance()->set('e_mess', array('work_mode_save' => 'Не удалось сохранить параметры режима работы'));
				}

				$this->redirect('gate/list');
			break;
			
			case 'open'://включить счетчики свободных мест
				echo Debug::vars('295', $_POST); exit;
		
					Model::factory('gates')->check_count_on();
					$this->redirect('gate');
			break;
			
			case 'set_tablo_text':		//сохранить параметры табло
				//echo Debug::vars('172', $_POST); exit;
				$_data=Validation::factory($this->request->post());
				$_data->rule('new_tablo_text', 'not_empty')
						->rule('new_tablo_text', 'is_array')
						;
				if($_data->check())
				{
					//echo Debug::vars('179 OK', $_data); //exit;
					Model::factory('gates')->update_gate_messages(Arr::get($_data, 'new_tablo_text'), Arr::get($_data, 'dx'), Arr::get($_data, 'dy'), Arr::get($_data, 'messColor'),Arr::get($_data, 'messScroll'));
					$this->redirect('gate');
				} else 
				{
					Session::instance()->set('e_mess', $_data->errors('Valid_mess'));
						$this->redirect('gate');
				}
		
			break;

			case 'save_cvs':		//сохранить настройки подключения к CVS
				$post = $this->request->post();
				$input = Model_Cvs::extractInput(is_array($post) ? $post : array());
				$errors = array();
				$settings = Model_Cvs::validate($input, $errors);

				if ($settings === FALSE)
				{
					Session::instance()->set('e_mess', $errors);
				}
				elseif (Model_Cvs::save($settings))
				{
					Session::instance()->set('ok_mess', array('cvs_saved' => 'Настройки подключения к cvs сохранены'));
				}
				else
				{
					Session::instance()->set('e_mess', array('cvs_save' => 'Не удалось сохранить настройки подключения к cvs'));
				}

				$this->redirect('gate/list');
			break;

			case 'check_cvs':		//проверить подключение к CVS по введённым настройкам
				$post = $this->request->post();
				$post = is_array($post) ? $post : array();
				$errors = array();

				if (Model_Cvs::hasInput($post))
				{
					$input = Model_Cvs::extractInput($post);
					$settings = Model_Cvs::validate($input, $errors);
				}
				else
				{
					$settings = Model_Cvs::load();
					if (Model_Cvs::validate($settings, $errors) === FALSE)
					{
						$settings = FALSE;
					}
				}

				$ok = FALSE;
				if ($settings !== FALSE)
				{
					$check_url = Model_Cvs::buildUrl($settings);
					$ok = Model_Cvs::checkConnection($check_url);
				}

				$message = $ok ? 'OK' : 'Ошибка подключения';

				if ($this->request->is_ajax())
				{
					$this->auto_render = FALSE;
					$this->response->headers('Content-Type', 'application/json');
					$this->response->body(json_encode(array(
						'status' => $ok ? 'ok' : 'error',
						'message' => $message,
					)));
					break;
				}

				if ($ok)
				{
					Session::instance()->set('ok_mess', array('cvs_check' => $message));
				}
				else
				{
					Session::instance()->set('e_mess', array('cvs_check' => $message));
				}

				$this->redirect('gate/list');
			break;
			
			default:
				//echo Debug::vars('95 controller gate', $_GET, $_POST); exit;
			break;
		}
				
	}
	
	public function action_edit()//редактировать и просматривать  ворота
	{
		if ( ! Auth::instance()->logged_in())
		{
			Session::instance()->set('e_mess', array('auth_required' => 'Для редактирования ворот требуется авторизация'));
			$this->redirect('gate/list');
		}

		$id_gate = $this->request->param('id');

		// id приходит из адреса, поэтому в SQL отдаём только цифры
		if ( ! ctype_digit((string) $id_gate))
		{
			Session::instance()->set('e_mess', array('ok_mess' => 'Некорректный номер КПП'));
			$this->redirect('gate/list');
		}

		// gate/edit ждёт объект Gate (обращается к $info_gate->name и т.д.),
		// а не массив из Model_Gates::get_info_gate()
		$info_gate = new Gate($id_gate);

		if (empty($info_gate->id))
		{
			Session::instance()->set('e_mess', array('ok_mess' => 'КПП '.$id_gate.' не найдено'));
			$this->redirect('gate/list');
		}

		$content = View::factory('gate/edit', array(
			'info_gate'=>$info_gate,
		));
		$this->template->content = $content;
	}
	
	
	
	
} 
