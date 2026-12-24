<?php defined('SYSPATH') or die('No direct script access.');

$summary = array(
	array('Жилые комплексы (HL_RESIDENT)', $stat['resident_count']),
	array('Парковочные площадки (HL_PARKING)', $stat['parking_count']),
	array('Проектная мощность парковочных площадок (MAXCOUNT)', $stat['parking_maxcount']),
	array('Машиноместа всего (HL_PLACE)', $stat['place_count']),
	array('Сформировано гаражей (HL_GARAGE)', $stat['garage_count']),
	array('Машиноместа, не входящие в гаражи', $stat['place_without_garage_count']),
	array('Автомобилей на территории (HL_INSIDE)', $stat['inside_count']),
	array('Квартир паркуется на паркинге (HL_ORGACCESS)', $stat['orgaccess_count']),
	array('Автомобилей может заехать в гараж (действующие ГРЗ)', $stat['garage_car_count']),
);
?>
<div class="panel panel-primary">
	<div class="panel-heading">
		<h3 class="panel-title"><?php echo __('Панель управления'); ?></h3>
	</div>
	<div class="panel-body">
		<p class="text-muted"><?php echo __('Сводная информация по парковочной системе'); ?></p>

		<table class="table table-striped table-bordered table-condensed">
			<tbody>
				<?php foreach ($summary as $row): ?>
				<tr>
					<td><?php echo $row[0]; ?></td>
					<td class="text-right"><strong><?php echo (int) $row[1]; ?></strong></td>
				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>

<div class="panel panel-primary">
	<div class="panel-heading">
		<h3 class="panel-title"><?php echo __('Машиноместа по парковочным площадкам'); ?></h3>
	</div>
	<div class="panel-body">
		<div class="table-responsive">
			<table class="table table-striped table-hover table-condensed">
				<thead>
					<tr>
						<th><?php echo __('ID'); ?></th>
						<th><?php echo __('Парковочная площадка'); ?></th>
						<th><?php echo __('Жилой комплекс'); ?></th>
						<th class="text-right"><?php echo __('Проектная мощность (MAXCOUNT)'); ?></th>
						<th class="text-right"><?php echo __('Количество машиномест (HL_PLACE)'); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if (empty($parkings)): ?>
					<tr>
						<td colspan="5" class="text-center"><?php echo __('Парковочные площадки не найдены'); ?></td>
					</tr>
					<?php else: ?>
						<?php $total_maxcount = 0; $total_places = 0; ?>
						<?php foreach ($parkings as $parking): ?>
						<?php
							$total_maxcount += $parking['maxcount'];
							$total_places   += $parking['place_count'];
						?>
						<tr>
							<td><?php echo (int) $parking['id']; ?></td>
							<td><?php echo HTML::chars($parking['name']); ?></td>
							<td><?php echo HTML::chars($parking['resident_name']); ?></td>
							<td class="text-right"><?php echo (int) $parking['maxcount']; ?></td>
							<td class="text-right"><?php echo (int) $parking['place_count']; ?></td>
						</tr>
						<?php endforeach; ?>
						<tr>
							<td colspan="3"><strong><?php echo __('Итого'); ?></strong></td>
							<td class="text-right"><strong><?php echo (int) $total_maxcount; ?></strong></td>
							<td class="text-right"><strong><?php echo (int) $total_places; ?></strong></td>
						</tr>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
