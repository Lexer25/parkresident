<?php defined('SYSPATH') OR die('No direct access allowed.');
/**
* @package    ParkResident/Rmo
 * @category   Base
 * @author     Artonit
 * @copyright  (c) 2025 Artonit Team
 * @license    http://artonit/ru 
 
 */

class Model_Rmo extends Model {
	
	private $requestPort=8080;
	//Команда на открывание ворот. Отправляется в другую систему 
	public function sendOpen($id_gate)
	{
		//echo Debug::vars('17 готовлю отправку команды на открытие ворот '.$id_gate);//exit;
		$data=array (
				'id' => $id_gate,
				);
			//	echo Debug::vars('138', $data); exit;
			$answer=$this->sendRequestPostJson($data, 'dashboard/opengate');
			//Log::instance()->add(Log::NOTICE, '142 '. Debug::vars($answer));
			//echo Debug::vars('41 получил ответ на открытие ворот', $answer, is_object($answer));exit;
			 if(is_object($answer))
			{
				if($answer->result=='OK') 
				{
					return array('result'=>true);
				} else {
					Log::instance()->add(Log::NOTICE, '144 ворота не открылись. Причина: '. $answer->edesc);
					return array('result'=>false, 'edesc'=>$answer->edesc);
				}

			}	else {
				Log::instance()->add(Log::NOTICE, '146 ворота Не открылись, смотри ошибку в логах.');
				Log::instance()->add(Log::NOTICE, '148 '. Debug::vars($answer));
				return array('result'=>false, 'edesc'=>'Ошибка при получении ответа.');
			}				
	}
	
	
	//Отправк POST запроса. Данные должны быть в формате json
	public function sendRequestPostJson($data, $url)
	{
			$cvs_protocol = Setting::get('cvs_protocol', 'http');
			$cvs_ip = Setting::get('cvs_ip', 'localhost');
			$cvs_port = Setting::get('cvs_port', $this->requestPort);
			$cvs_url = Setting::get('cvs_url', '/cvs');

			$cvs_path = rtrim('/'.trim((string) $cvs_url, '/'), '/');
			$request_url = $cvs_protocol.'://'.$cvs_ip.':'.$cvs_port.$cvs_path.'/'.ltrim((string) $url, '/');

			 Log::instance()->add(Log::NOTICE, '153 отправлен тестовый запрос на адрес '.$request_url);
			 //Log::instance()->add(Log::NOTICE, '154 '.Debug::vars($data));
			
			$request = Request::factory($request_url)
					
					->method(Request::POST)
					
					//->body($data)
					->post($data);
			
			try{
				//echo Debug::vars('166', $request->execute());exit;
				$response=$request->execute();
				Log::instance()->add(Log::NOTICE, '168-168 ответ sendRequestPostJson'.Debug::vars($response->status()));
				//Log::instance()->add(Log::NOTICE, '168 ответ sendRequestPostJson'.Debug::vars($response));
				$answer=json_decode($response->body());
				Log::instance()->add(Log::NOTICE, '169 ответ sendRequestPostJson'.Debug::vars($response->body()));
				//Log::instance()->add(Log::NOTICE, '171 ответ sendRequestPostJson'.Debug::vars($answer));
				return $answer;
			} catch (Exception $e) {
			Log::instance()->add(Log::DEBUG, '#69 '.$e->getMessage());
			//echo Debug::vars('171', $e->getMessage());exit;
			return false;

		}	
			
			//return $request->body();
	}

	/**	28.09.2025 Получить список gate 
	*/
	public function getListGate($id_parking=0, $is_enter = null)// 
	{
		$res=array();
		
		$sql='select hlp.id from hl_param hlp';
		
		//echo Debug::vars('35', $sql); exit;
		try{
			$query = DB::query(Database::SELECT, $sql)
				->execute(Database::instance('fb'))
				->as_array();
			
			
		} catch  (Exception $e) {
			Log::instance()->add(Log::ERROR, $e->getMessage());
					}
		//echo Debug::vars('26', $query);exit;
		return $query;		
	}

	
	
	
}
