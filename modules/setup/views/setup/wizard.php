<?php defined('SYSPATH') OR die('No direct access allowed.'); ?>
<script type="text/javascript">
    $(function() {
        $("#tablesorter_ge").tablesorter({sortList:[[0,0]], headers: {}});
    });
</script>

<div class="panel panel-primary">
    <div class="panel-heading">
        <h3 class="panel-title"><?php echo __('Настройка СКУД для работы парковочной системы');?></h3>
    </div>
    <div class="panel-body">

        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title"><?php echo __('Настройка параметров');?></h3>
            </div>
            <div class="panel-body">
                <table class="table table-striped table-hover table-condensed">
                    <thead>
                    <tr>
                        <th><?echo __('№ п/п');?></th>
                        <th><?echo __('Параметр');?></th>
                        <th><?echo __('Значение');?></th>
                        <th><?echo __('Сохранить');?></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php
                    $setting = new Setting();
                    $i = 0;
                    ?>
                    <tr>
                        <td><?php echo ++$i; ?></td>
                        <td>Т1 Время блокировки повторного распознавания delay_cvs (сек)</td>
                        <td><?php echo Form::input('value', $setting->get('delay_cvs'), array(
                            'form' => 'setting_form_1',
                            'class' => 'form-control',
                        )); ?></td>
                        <td>
                            <?php
                            echo Form::open('wizard/cvs', array('id' => 'setting_form_1'));
                            echo Form::hidden('csrf', Security::token());
                            echo Form::hidden('type', 'int');
                            echo Form::hidden('name', 'delay_cvs');
                            echo Form::button('cvs', 'Сохранить', array('type' => 'submit', 'class' => 'btn btn-default btn-sm'));
                            echo Form::close();
                            ?>
                        </td>
                    </tr>
                    <tr>
                        <td><?php echo ++$i; ?></td>
                        <td>Т3 Время блокировки второй проезд через реверсивные ворота delayReversRepeat (сек)</td>
                        <td><?php echo Form::input('value', $setting->get('delayReversRepeat'), array(
                            'form' => 'setting_form_2',
                            'class' => 'form-control',
                        )); ?></td>
                        <td>
                            <?php
                            echo Form::open('wizard/cvs', array('id' => 'setting_form_2'));
                            echo Form::hidden('csrf', Security::token());
                            echo Form::hidden('type', 'int');
                            echo Form::hidden('name', 'delayReversRepeat');
                            echo Form::button('cvs', 'Сохранить', array('type' => 'submit', 'class' => 'btn btn-default btn-sm'));
                            echo Form::close();
                            ?>
                        </td>
                    </tr>
                    <tr>
                        <td><?php echo ++$i; ?></td>
                        <td>Минимальная длина названия машиноместа. Если введённый номер короче указанной длины, то слева будут добавлены символы "0".</td>
                        <td><?php echo Form::input('value', $setting->get('placeNameLenght', 3), array(
                            'form' => 'setting_form_3',
                            'class' => 'form-control',
                            'type' => 'number',
                            'min' => '2',
                            'max' => '4',
                        )); ?></td>
                        <td>
                            <?php
                            echo Form::open('wizard/cvs', array('id' => 'setting_form_3'));
                            echo Form::hidden('csrf', Security::token());
                            echo Form::hidden('type', 'int');
                            echo Form::hidden('name', 'placeNameLenght');
                            echo Form::button('cvs', 'Сохранить', array('type' => 'submit', 'class' => 'btn btn-default btn-sm'));
                            echo Form::close();
                            ?>
                        </td>
                    </tr>
                    <tr>
                        <td><?php echo ++$i; ?></td>
                        <td>Применять форматирование длины названия машиноместа</td>
                        <td><?php echo Form::checkbox('value', 1, $setting->get('placeNameLenghtApply', 0) == 1, array(
                            'form' => 'setting_form_4',
                        )); ?></td>
                        <td>
                            <?php
                            echo Form::open('wizard/cvs', array('id' => 'setting_form_4'));
                            echo Form::hidden('csrf', Security::token());
                            echo Form::hidden('type', 'int');
                            echo Form::hidden('name', 'placeNameLenghtApply');
                            echo Form::button('cvs', 'Сохранить', array('type' => 'submit', 'class' => 'btn btn-default btn-sm'));
                            echo Form::close();
                            ?>
                        </td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <?php
      /*   if ( ! empty($showAccessLevel))
        {
            $file = Kohana::find_file('views/setup', 'viewAccessLevel');

            if ($file)
            {
                include $file;
            }
        }

        if ( ! empty($showServers))
        {
            $file = Kohana::find_file('views/setup', 'viewTsList');

            if ($file)
            {
                include $file;
            }
        }

        if ( ! empty($showDevices))
        {
            $file = Kohana::find_file('views/setup', 'viewDeviceList');

            if ($file)
            {
                include $file;
            }
        } */
        ?>
    </div>
</div>
