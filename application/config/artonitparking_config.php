<?php defined('SYSPATH') or die('No direct script access.');
 
return array(
   	'developer'=>'www.artonit.ru',
	'emulated_cvs'=>false, // true - эмуляция CVS включена, на форме ГРЗ появляются кнопки эмуляции запроса от CVS; false - эмуляция выключена, кнопки скрыты
	'direct_gate_control'=>true,// true - непосредственное управление воротами включено, кнопки выведены на панель управления; false - выключены
	'checkdb'=>true,// true - вывод пунктов меню настройки базы данных
	'noViewEventsList'=>array(1,2),//эти события не будут выводится в списке "События"
	'order_gate'=>array(3, 4, 2, 7, 5, 6, 8, 9, 10, 11),//порядок вывода ворот на экран слева направо
	'deepEvent'=>30,//глубина событий для показа на формах
);