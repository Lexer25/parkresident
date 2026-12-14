<?php
// 5.10.2025
// блок управления названиями машиномест. Пока что он нужен только для вывода кнопки Преобразовать название.
?>


<div class="panel panel-primary">
	<div class="panel-heading">
		<h3 class="panel-title"><?php echo 'Управления названиями машиномест';?></h3>
	</div>
	<div class="panel-body">

		<table class="table table-striped table-hover table-condensed">
			<thead>
			<tr>
				<th><?php echo __('№ п/п');?></th>
				<th><?php echo __('Параметр');?></th>
				<th><?php echo __('Значение');?></th>
				<th><?php echo __('Сохранить');?></th>
			</tr>
			</thead>
			<tbody>
			<?php
			$setting = new Setting();
			$i = 0;
			?>
			<tr>
				<td><?php echo ++$i; ?></td>
				<td>Минимальная длина названия машиноместа. Если введённый номер короче указанной длины, то слева будут добавлены символы "0".</td>
				<td><?php echo Form::input('value', $setting->get('placeNameLenght', 3), array(
					'form' => 'place_setting_form_1',
					'type' => 'number',
					'min' => '2',
					'max' => '4',
				)); ?></td>
				<td>
					<?php
					echo Form::open('wizard/cvs', array('id' => 'place_setting_form_1'));
					echo Form::hidden('csrf', Security::token());
					echo Form::hidden('type', 'int');
					echo Form::hidden('name', 'placeNameLenght');
					echo Form::button('cvs', 'Сохранить', array('type' => 'submit', 'disabled' => 'disabled'));
					echo Form::close();
					?>
				</td>
			</tr>
			<tr>
				<td><?php echo ++$i; ?></td>
				<td>Применять форматирование длины названия машиноместа</td>
				<td><?php echo Form::checkbox('value', 1, $setting->get('placeNameLenghtApply', 0) == 1, array(
					'form' => 'place_setting_form_2',
				)); ?></td>
				<td>
					<?php
					echo Form::open('wizard/cvs', array('id' => 'place_setting_form_2'));
					echo Form::hidden('csrf', Security::token());
					echo Form::hidden('type', 'int');
					echo Form::hidden('name', 'placeNameLenghtApply');
					echo Form::button('cvs', 'Сохранить', array('type' => 'submit', 'disabled' => 'disabled'));
					echo Form::close();
					?>
				</td>
			</tr>
			</tbody>
		</table>
		<?php
		if (Auth::Instance()->logged_in()) echo HTML::anchor('wizard', 'Изменить настройки');
		?>

	</div>
</div>
