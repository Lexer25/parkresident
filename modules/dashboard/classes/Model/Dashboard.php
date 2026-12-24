<?php defined('SYSPATH') OR die('No direct access allowed.');
/**
 * Модель сводной статистики по парковочной системе.
 *
 * @package    ParkResident/Dashboard
 * @category   Model
 * @author     Artonit
 * @copyright  (c) 2025 Artonit Team
 * @license    http://artonit/ru
 */
class Model_Dashboard extends Model {

	/**
	 * Сводные показатели по системе.
	 *
	 * @return  array
	 */
	public function getStat()
	{
		return array(
			'resident_count'             => $this->_scalar('SELECT COUNT(*) AS C FROM HL_RESIDENT'),
			'parking_count'              => $this->_scalar('SELECT COUNT(*) AS C FROM HL_PARKING'),
			'parking_maxcount'           => $this->_scalar('SELECT COALESCE(SUM(MAXCOUNT), 0) AS C FROM HL_PARKING'),
			'place_count'                => $this->_scalar('SELECT COUNT(*) AS C FROM HL_PLACE'),
			'garage_count'               => $this->_scalar('SELECT COUNT(DISTINCT ID_GARAGENAME) AS C FROM HL_GARAGE'),
			'place_without_garage_count' => $this->_scalar('SELECT COUNT(*) AS C FROM HL_PLACE hlp WHERE NOT EXISTS (SELECT 1 FROM HL_GARAGE hlg WHERE hlg.ID_PLACE = hlp.ID)'),
			'inside_count'               => $this->_scalar('SELECT COUNT(*) AS C FROM HL_INSIDE'),
			'orgaccess_count'            => $this->_scalar('SELECT COUNT(DISTINCT ID_ORG) AS C FROM HL_ORGACCESS'),
			'garage_car_count'           => $this->_scalar('SELECT COUNT(*) AS C FROM HL_ORGACCESS hlo JOIN PEOPLE p ON hlo.ID_ORG = p.ID_ORG JOIN CARD c ON c.ID_PEP = p.ID_PEP WHERE c.ID_CARDTYPE = 4 AND c.TIMEEND > CURRENT_TIMESTAMP'),
		);
	}

	/**
	 * Количество машиномест для каждой парковочной площадки.
	 *
	 * @return  array
	 */
	public function getParkingStat()
	{
		$sql = 'SELECT hlp.ID,
					hlp.NAME,
					hlp.MAXCOUNT,
					hlp.PARENT,
					hlr.NAME AS RESIDENT_NAME,
					(SELECT COUNT(*) FROM HL_PLACE hlp2 WHERE hlp2.ID_PARKING = hlp.ID) AS PLACE_COUNT
				FROM HL_PARKING hlp
				LEFT JOIN HL_RESIDENT hlr ON hlr.ID = hlp.PARENT
				ORDER BY hlp.ID';

		try
		{
			$rows = DB::query(Database::SELECT, $sql)
				->execute(Database::instance('fb'))
				->as_array();
		}
		catch (Exception $e)
		{
			Log::instance()->add(Log::ERROR, 'Dashboard: '.$e->getMessage());
			return array();
		}

		$result = array();

		foreach ($rows as $row)
		{
			$result[] = array(
				'id'            => (int) Arr::get($row, 'ID'),
				'name'          => $this->_utf8(Arr::get($row, 'NAME')),
				'parent'        => (int) Arr::get($row, 'PARENT'),
				'resident_name' => $this->_utf8(Arr::get($row, 'RESIDENT_NAME')),
				'maxcount'      => (int) Arr::get($row, 'MAXCOUNT'),
				'place_count'   => (int) Arr::get($row, 'PLACE_COUNT'),
			);
		}

		return $result;
	}

	/**
	 * Выполнить запрос, возвращающий единственное числовое значение.
	 *
	 * @param   string  $sql
	 * @return  integer
	 */
	protected function _scalar($sql)
	{
		try
		{
			$value = DB::query(Database::SELECT, $sql)
				->execute(Database::instance('fb'))
				->get('C');

			return (int) $value;
		}
		catch (Exception $e)
		{
			Log::instance()->add(Log::ERROR, 'Dashboard: '.$e->getMessage());
			return 0;
		}
	}

	/**
	 * Преобразовать строку из кодировки БД в UTF-8.
	 *
	 * @param   string  $value
	 * @return  string
	 */
	protected function _utf8($value)
	{
		if ($value === NULL)
			return '';

		$converted = iconv('windows-1251', 'UTF-8', $value);

		return ($converted === FALSE) ? $value : $converted;
	}

}
