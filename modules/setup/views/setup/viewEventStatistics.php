<?php defined('SYSPATH') OR die('No direct access allowed.'); ?>
<div class="panel panel-primary">
    <div class="panel-heading">
        <h3 class="panel-title"><?php echo __('События парковочной системы');?></h3>
    </div>
    <div class="panel-body">

        <?php if ( ! empty($eventStatsError)): ?>
            <div class="alert alert-warning"><?php echo HTML::chars($eventStatsError); ?></div>
        <?php endif; ?>

        <?php if ( ! empty($eventsAvailable)): ?>
            <div class="row">

                <div class="col-md-4">
                    <h4>Статистика по датам</h4>
                    <?php if ( ! empty($monthStats)): ?>
                        <div style="max-height: 260px; overflow-y: auto;">
                            <table class="table table-condensed table-striped">
                                <thead>
                                <tr>
                                    <th>Месяц</th>
                                    <th>Событий</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($monthStats as $row): ?>
                                    <tr>
                                        <td><?php echo HTML::chars(Arr::get($row, 'YM', Arr::get($row, 'ym', ''))); ?></td>
                                        <td><?php echo (int) Arr::get($row, 'CNT', Arr::get($row, 'cnt', 0)); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">Данных нет.</p>
                    <?php endif; ?>
                </div>

                <div class="col-md-4">
                    <h4>Статистика по событиям</h4>
                    <?php if ( ! empty($typeStats)): ?>
                        <div style="max-height: 260px; overflow-y: auto;">
                            <table class="table table-condensed table-striped">
                                <thead>
                                <tr>
                                    <th>Код</th>
                                    <th>Событие</th>
                                    <th>Количество</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($typeStats as $row): ?>
                                    <?php
                                    $event_name = iconv(
                                        'windows-1251',
                                        'UTF-8//IGNORE',
                                        (string) Arr::get($row, 'NAME', Arr::get($row, 'name', ''))
                                    );
                                    ?>
                                    <tr>
                                        <td><?php echo (int) Arr::get($row, 'EVENT_CODE', Arr::get($row, 'event_code', 0)); ?></td>
                                        <td><?php echo HTML::chars($event_name); ?></td>
                                        <td><?php echo (int) Arr::get($row, 'CNT', Arr::get($row, 'cnt', 0)); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">Данных нет.</p>
                    <?php endif; ?>
                </div>

                <div class="col-md-4">
                    <h4>Удаление событий</h4>
                    <?php echo Form::open('checkdb/deleteEvents'); ?>
                    <?php echo Form::hidden('csrf', Security::token()); ?>

                    <div class="form-group">
                        <?php echo Form::label('event_code', 'Тип события'); ?>
                        <?php
                        $event_options = array('all' => 'Все типы');
                        foreach ($eventCodes as $event)
                        {
                            $event_name = iconv(
                                'windows-1251',
                                'UTF-8//IGNORE',
                                (string) Arr::get($event, 'NAME', Arr::get($event, 'name', ''))
                            );
                            $event_options[Arr::get($event, 'ID', Arr::get($event, 'id'))] =
                                Arr::get($event, 'ID', Arr::get($event, 'id')).' — '.$event_name;
                        }
                        echo Form::select('event_code', $event_options, 'all', array('class' => 'form-control'));
                        ?>
                    </div>

                    <div class="form-group">
                        <?php echo Form::label('date_from', 'С даты'); ?>
                        <?php echo Form::input('date_from', '', array('type' => 'date', 'class' => 'form-control')); ?>
                    </div>

                    <div class="form-group">
                        <?php echo Form::label('date_to', 'По дату'); ?>
                        <?php echo Form::input('date_to', '', array('type' => 'date', 'class' => 'form-control')); ?>
                    </div>

                    <p class="help-block">
                        Должен быть задан хотя бы один фильтр: конкретный тип события или период.
                        Если выбран тип «Все типы», обязательно укажите период.
                    </p>

                    <p class="text-danger">
                        Удаление событий необратимо. Перед удалением рекомендуется сделать резервную копию.
                    </p>

                    <?php echo Form::button('deleteEvents', 'Удалить события', array(
                        'type' => 'submit',
                        'class' => 'btn btn-danger',
                        'onclick' => 'return confirm(\'Удалить события по выбранным условиям?\')',
                    )); ?>

                    <?php echo Form::close(); ?>
                </div>

            </div>
        <?php endif; ?>

    </div>
</div>
