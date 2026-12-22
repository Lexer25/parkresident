<?php defined('SYSPATH') OR die('No direct access allowed.'); ?>
<div class="panel panel-primary">
    <div class="panel-heading">
        <h3 class="panel-title"><?php echo __('Резервное копирование базы данных');?></h3>
    </div>
    <div class="panel-body">

        <?php if ( ! empty($backupError)): ?>
            <div class="alert alert-warning"><?php echo HTML::chars($backupError); ?></div>
        <?php endif; ?>

        <div class="row">

            <div class="col-md-3">
                <h4>Создать резервную копию</h4>
                <p class="text-muted">
                    Будет создан файл gbak в защищённом каталоге резервных копий.
                </p>
                <?php echo Form::open('checkdb/backup'); ?>
                <?php echo Form::hidden('csrf', Security::token()); ?>
                <?php echo Form::button('backup', 'Создать бэкап БД', array(
                    'type' => 'submit',
                    'class' => 'btn btn-primary',
                )); ?>
                <?php echo Form::close(); ?>
            </div>

            <div class="col-md-9">
                <h4>Восстановить базу данных из бэкапа</h4>
                <p class="text-danger">
                    Восстановление <strong>заменит текущую базу данных</strong>.
                    Другие пользователи и приложения должны быть отключены от БД.
                </p>

                <?php echo Form::open('checkdb/restore', array('enctype' => 'multipart/form-data')); ?>
                <?php echo Form::hidden('csrf', Security::token()); ?>

                <div class="form-group">
                    <?php echo Form::label('backup_file', 'Существующий файл резервной копии'); ?>
                    <?php
                    $backup_options = array('' => 'Выберите файл');
                    foreach ($backupFiles as $backup)
                    {
                        $backup_options[$backup['name']] = $backup['name'];
                    }
                    echo Form::select('backup_file', $backup_options, '', array('class' => 'form-control'));
                    ?>
                </div>

                <div class="form-group">
                    <?php echo Form::label('backup_upload', 'Или загрузить файл .fbk / .gbk'); ?>
                    <?php echo Form::file('backup_upload', array(
                        'class' => 'form-control',
                        'accept' => '.fbk,.gbk',
                    )); ?>
                    <p class="help-block">
                        Если файл загружен, используется он, а не файл из списка выше.
                        Для больших файлов увеличьте <code>upload_max_filesize</code> и <code>post_max_size</code> в PHP.
                    </p>
                </div>

                <div class="checkbox">
                    <label>
                        <?php echo Form::checkbox('confirm_restore', 1, FALSE, array('required' => 'required')); ?>
                        Подтверждаю замену текущей базы данных
                    </label>
                </div>

                <?php echo Form::button('restore', 'Восстановить БД', array(
                    'type' => 'submit',
                    'class' => 'btn btn-danger',
                    'onclick' => 'return confirm(\'Восстановить базу данных из выбранного файла? Текущая БД будет заменена.\')',
                )); ?>

                <?php echo Form::close(); ?>
            </div>

        </div>

        <h4>Файлы резервных копий</h4>

        <?php if (empty($backupFiles)): ?>
            <p class="text-muted">Файлов резервных копий пока нет.</p>
        <?php else: ?>
            <table class="table table-striped table-hover table-condensed">
                <thead>
                <tr>
                    <th>Файл</th>
                    <th>Дата</th>
                    <th>Размер</th>
                    <th>Скачать</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($backupFiles as $backup): ?>
                    <?php
                    $size = (int) $backup['size'];

                    if ($size >= 1048576)
                    {
                        $size_text = number_format($size / 1048576, 2, ',', ' ').' МБ';
                    }
                    else
                    {
                        $size_text = number_format($size / 1024, 1, ',', ' ').' КБ';
                    }
                    ?>
                    <tr>
                        <td><?php echo HTML::chars($backup['name']); ?></td>
                        <td><?php echo date('d.m.Y H:i', $backup['mtime']); ?></td>
                        <td><?php echo $size_text; ?></td>
                        <td>
                            <?php echo HTML::anchor(
                                'checkdb/downloadBackup?file='.rawurlencode($backup['name']),
                                'Скачать'
                            ); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

    </div>
</div>
