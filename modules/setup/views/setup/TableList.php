<?php defined('SYSPATH') OR die('No direct access allowed.'); ?>
<script type="text/javascript">
    $(function() {
        $("#tablesorter_ge").tablesorter({sortList:[[0,0]], headers: {}});
    });
</script>

<div class="panel panel-primary">
    <div class="panel-heading">
        <h3 class="panel-title"><?php echo __('Свойства базы данных СКУД');?></h3>
    </div>

    <div class="panel-body">
        Подключение к базе данных:
        <?php
        echo Form::open('checkdb/worker');
        echo Form::hidden('csrf', Security::token());
        ?>
        <table class="table table-striped table-hover table-condensed">
            <tr>
                <td>Имя подключения</td>
                <td><?php echo HTML::chars(iconv('CP1251', 'UTF-8', (string) Arr::get($about, 'connectName', ''))); ?></td>
            </tr>
            <tr>
                <td>Тип подключения</td>
                <td><?php echo HTML::chars(iconv('CP1251', 'UTF-8', (string) Arr::get($about, 'dsn', ''))); ?></td>
            </tr>
            <tr>
                <td>Путь к базе данных</td>
                <td><?php echo HTML::chars(iconv('cp866', 'UTF-8//IGNORE', (string) Arr::get($about, 'pathDB', ''))); ?></td>
            </tr>
            <tr>
                <td>IP</td>
                <td><?php echo HTML::chars(iconv('cp866', 'UTF-8//IGNORE', (string) Arr::get($about, 'Server', ''))); ?></td>
            </tr>
        </table>

        Таблицы
        <table id="tablesorter_ge" class="table table-striped table-hover table-condensed tablesorter">
            <thead>
            <tr>
                <th><?php echo __('№ п/п');?></th>
                <th><?php echo __('Таблица');?></th>
                <th><?php echo __('Описание');?></th>
                <th><?php echo __('Наличие таблицы.');?></th>
                <th><?php echo __('Добавить таблицу');?></th>
                <th><?php echo __('Удалить таблицу');?></th>
                <th><?php echo __('Добавить данные');?></th>
                <th><?php echo __('Удалить данные');?></th>
            </tr>
            </thead>
            <tbody>
            <?php
            $i = 0;

            foreach ($tableList as $value)
            {
                $present = Arr::get($tableListCheck, $value);
                $has_script = Arr::get($tableScriptList, $value, FALSE);
                $has_data = in_array($value, $dataList, TRUE);
                $has_data_script = Arr::get($dataScriptList, $value, FALSE);
                $description = Arr::get($parkdb->aboutTable($value), 'RDB$DESCRIPTION');

                echo '<tr>';
                echo '<td>'.++$i.'</td>';
                echo '<td>'.HTML::chars($value).'</td>';
                echo '<td>'.nl2br(HTML::chars(iconv('windows-1251', 'UTF-8//IGNORE', (string) $description))).'</td>';
                echo '<td>'.($present ? HTML::image('static/images/green-check.png', array('alt' => 'true')) : 'нет').'</td>';

                echo '<td>';
                if ($present)
                {
                    echo Form::button('addTable', 'Добавить таблицу', array(
                        'value' => $value,
                        'disabled' => 'disabled',
                    ));
                }
                elseif ( ! $has_script)
                {
                    echo 'Нет SQL-скрипта';
                }
                else
                {
                    echo Form::button('addTable', 'Добавить таблицу', array('value' => $value));
                }
                echo '</td>';

                echo '<td>';
                if ($present)
                {
                    echo Form::button('delTable', 'Удалить таблицу', array(
                        'value' => $value,
                        'onclick' => 'return confirm(\'Удалить таблицу '.$value.'?\')',
                    ));
                }
                else
                {
                    echo '-';
                }
                echo '</td>';

                echo '<td>';
                if ($present AND $has_data AND $has_data_script)
                {
                    echo Form::button('addTableData', 'Добавить данные', array('value' => $value));
                }
                else
                {
                    echo '-';
                }
                echo '</td>';

                echo '<td>';
                if ($present AND $has_data)
                {
                    echo Form::button('delTableData', 'Удалить данные', array(
                        'value' => $value,
                        'onclick' => 'return confirm(\'Удалить все данные таблицы '.$value.'?\')',
                    ));
                }
                else
                {
                    echo '-';
                }
                echo '</td>';

                echo '</tr>';
            }
            ?>
            </tbody>
        </table>

        <?php
        echo Form::button('addAllTable', 'Добавить все таблицы, процедуры, триггеры и генераторы', array('value' => 'all'));
        echo Form::button('delAllTable', 'Удалить все таблицы, процедуры, триггеры и генераторы', array(
            'value' => 'all',
            'onclick' => 'return confirm(\'Удалить все объекты модуля?\')',
        ));
        ?>

        <h2>Процедуры</h2>
        <table id="tablesorter_ge2" class="table table-striped table-hover table-condensed tablesorter">
            <thead>
            <tr>
                <th><?php echo __('№ п/п');?></th>
                <th><?php echo __('Название процедуры');?></th>
                <th><?php echo __('Процедура установлена.');?></th>
                <th><?php echo __('Добавить процедуру');?></th>
                <th><?php echo __('Удалить процедуру');?></th>
            </tr>
            </thead>
            <tbody>
            <?php
            $i = 0;

            foreach ($procedureList as $value)
            {
                echo '<tr>';
                echo '<td>'.++$i.'</td>';
                echo '<td>'.HTML::chars($value).'</td>';
                echo '<td>'.(Arr::get($procedureListCheck, $value) ? HTML::image('static/images/green-check.png', array('alt' => 'true')) : 'нет').'</td>';
                echo '<td>'.Form::button('addProcedure', 'Добавить процедуру', array('value' => $value)).'</td>';
                echo '<td>'.Form::button('delProcedure', 'Удалить процедуру', array(
                    'value' => $value,
                    'onclick' => 'return confirm(\'Удалить процедуру '.$value.'?\')',
                )).'</td>';
                echo '</tr>';
            }
            ?>
            </tbody>
        </table>

        <h2>Триггеры</h2>
        <table id="tablesorter_ge3" class="table table-striped table-hover table-condensed tablesorter">
            <thead>
            <tr>
                <th><?php echo __('№ п/п');?></th>
                <th><?php echo __('Название триггера');?></th>
                <th><?php echo __('Триггер установлен.');?></th>
                <th><?php echo __('Добавить триггер');?></th>
                <th><?php echo __('Удалить триггер');?></th>
            </tr>
            </thead>
            <tbody>
            <?php
            $i = 0;

            foreach ($triggerList as $value)
            {
                echo '<tr>';
                echo '<td>'.++$i.'</td>';
                echo '<td>'.HTML::chars($value).'</td>';
                echo '<td>'.(Arr::get($triggerListCheck, $value) ? HTML::image('static/images/green-check.png', array('alt' => 'true')) : 'нет').'</td>';
                echo '<td>'.Form::button('addTrigger', 'Добавить триггер', array('value' => $value)).'</td>';
                echo '<td>'.Form::button('delTrigger', 'Удалить триггер', array(
                    'value' => $value,
                    'onclick' => 'return confirm(\'Удалить триггер '.$value.'?\')',
                )).'</td>';
                echo '</tr>';
            }
            ?>
            </tbody>
        </table>

        <?php
        echo Form::close();
        ?>
    </div>
</div>
