<!-- views/setup/device_edit_form.php -->
<?php defined('SYSPATH') OR die('No direct access allowed.'); ?>
<div class="panel panel-primary">
    <div class="panel-heading">
        <h3 class="panel-title"><?php echo __('Редактирование устройства'); ?></h3>
    </div>
    <div class="panel-body">
        <?php echo Form::open('wizard/saveDevice'); ?>
        <?php echo Form::hidden('csrf', Security::token()); ?>
        <?php echo Form::hidden('id_dev', $device['ID_DEV']); ?>
        <div class="form-group">
            <label><?php echo __('Сервер'); ?></label>
            <?php
            $server_options = array();
            foreach ($servers as $server)
            {
                $server_options[$server['ID_SERVER']] = iconv('windows-1251', 'UTF-8//IGNORE', $server['NAME']);
            }
            echo Form::select('ID_SERVER', $server_options, $device['ID_SERVER'], array('class' => 'form-control'));
            ?>
        </div>
        <div class="form-group">
            <label><?php echo __('Сетевой адрес'); ?></label>
            <?php echo Form::input('NETADDR', $device['NETADDR'], array('class' => 'form-control')); ?>
        </div>
        <div class="form-group">
            <label><?php echo __('Название'); ?></label>
            <?php echo Form::input('NAME', $device['NAME'], array('class' => 'form-control')); ?>
        </div>
        <div class="form-group">
            <label><?php echo __('Интервал'); ?></label>
            <?php echo Form::input('INTERVAL', $device['INTERVAL'], array('class' => 'form-control')); ?>
        </div>
        <div class="form-group">
            <label><?php echo __('DSS1'); ?></label>
            <?php echo Form::input('DSS1', $device['DSS1'], array('class' => 'form-control')); ?>
        </div>
        <div class="form-group">
            <label><?php echo __('DSS2'); ?></label>
            <?php echo Form::input('DSS2', $device['DSS2'], array('class' => 'form-control')); ?>
        </div>
        <div class="form-group">
            <label><?php echo __('Флаг'); ?></label>
            <?php echo Form::input('FLAG', $device['FLAG'], array('class' => 'form-control')); ?>
        </div>
        <div class="form-group">
            <label><?php echo __('ID плана'); ?></label>
            <?php echo Form::input('ID_PLAN', $device['ID_PLAN'], array('class' => 'form-control')); ?>
        </div>
        <div class="form-group">
            <label><?php echo __('POS_X'); ?></label>
            <?php echo Form::input('POS_X', $device['POS_X'], array('class' => 'form-control')); ?>
        </div>
        <div class="form-group">
            <label><?php echo __('POS_Y'); ?></label>
            <?php echo Form::input('POS_Y', $device['POS_Y'], array('class' => 'form-control')); ?>
        </div>
        <div class="form-group">
            <label><?php echo __('Пароль'); ?></label>
            <?php echo Form::input('PSW', $device['PSW'], array('class' => 'form-control')); ?>
        </div>
        <div class="form-group">
            <label><?php echo __('Активность'); ?></label>
            <?php echo Form::select('ACTIVE', array('1' => 'Да', '0' => 'Нет'), $device['ACTIVE'], array('class' => 'form-control')); ?>
        </div>
        <div class="form-group">
            <label><?php echo __('Конфигурация'); ?></label>
            <?php echo Form::input('CONFIG', $device['CONFIG'], array('class' => 'form-control')); ?>
        </div>
        <div class="form-group">
            <label><?php echo __('Параметры'); ?></label>
            <?php echo Form::input('PARAM', $device['PARAM'], array('class' => 'form-control')); ?>
        </div>
        <div class="form-group">
            <label><?php echo __('Тег'); ?></label>
            <?php echo Form::input('TAGNAME', $device['TAGNAME'], array('class' => 'form-control')); ?>
        </div>
        <div class="form-group">
            <?php echo Form::button('saveDevice', 'Сохранить', array('type' => 'submit')); ?>
        </div>
        <?php echo Form::close(); ?>
    </div>
</div>
