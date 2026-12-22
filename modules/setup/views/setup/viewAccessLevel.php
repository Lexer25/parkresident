	<div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title"><?php echo __('Категории доступа');?></h3>
            </div>
            <div class="panel-body">
                <table class="table table-striped table-hover table-condensed">
                    <thead>
                    <tr>
                        <th><?php echo __('№ п/п');?></th>
                        <th><?php echo __('Парковочная площадка');?></th>
                        <th><?php echo __('Наличие в БД СКУД.');?></th>
                        <th><?php echo __('Добавить');?></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php
                    $i = 0;
                    // Получить список парковочных площадок. Их названия будут переданы в СКУД как категории доступа.
                    $list = Model::factory('ParkingPlace')->get_list();

                    foreach ($list as $value)
                    {
                        $parking = new Parking(Arr::get($value, 'ID'));
                        $parking_name = iconv('windows-1251', 'UTF-8//IGNORE', (string) $parking->name);

                        echo '<tr>';
                        echo '<td>'.++$i.'</td>';
                        echo '<td>'.HTML::chars($parking_name).'</td>';
                        echo '<td>';
                        echo ! Model_wizard::checkAccessNameIsPresent($parking_name)
                            ? HTML::image('static/images/green-check.png', array('alt' => 'true'))
                            : 'нет';
                        echo '</td>';
                        echo '<td>';
                        echo Form::open('wizard/addAccessname');
                        echo Form::hidden('csrf', Security::token());
                        echo Form::hidden('name', $parking_name);
                        echo Form::button('addAccessname2', 'Добавить категорию доступа в СКУД', array('value' => $parking_name));
                        echo Form::close();
                        echo '</td>';
                        echo '</tr>';
                    }
                    ?>
                    </tbody>
                </table>
            </div>
        </div>
