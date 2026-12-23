<?php defined('SYSPATH') OR die('No direct access allowed.'); ?>
<?php
if ( ! isset($cvs_settings) OR ! is_array($cvs_settings))
{
	$cvs_settings = Model_Cvs::load();
}
$cvs_settings = array_merge(Model_Cvs::defaults(), $cvs_settings);

$cvs_protocol = $cvs_settings[Model_Cvs::NAME_PROTOCOL];
$cvs_ip = $cvs_settings[Model_Cvs::NAME_IP];
$cvs_port = $cvs_settings[Model_Cvs::NAME_PORT];
$cvs_url = $cvs_settings[Model_Cvs::NAME_URL];

$ipv4_pattern = '^(?:(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)\.){3}(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)$';
$cvs_can_edit = Auth::Instance()->logged_in();

$protocol_attributes = array('id' => 'cvs_protocol', 'class' => 'form-control');
$ip_attributes = array(
	'id' => 'cvs_ip',
	'class' => 'form-control',
	'type' => 'text',
	'maxlength' => '15',
	'placeholder' => '192.168.1.10',
	'pattern' => $ipv4_pattern,
	'title' => 'Например: 192.168.1.10',
	'autocomplete' => 'off',
	'required' => 'required',
);
$url_attributes = array(
	'id' => 'cvs_url',
	'class' => 'form-control',
	'type' => 'text',
	'maxlength' => '100',
	'placeholder' => '/cvs',
	'autocomplete' => 'off',
	'required' => 'required',
);

if ( ! $cvs_can_edit)
{
	$protocol_attributes['disabled'] = 'disabled';
	$ip_attributes['readonly'] = 'readonly';
	$url_attributes['readonly'] = 'readonly';
}
?>

<div class="panel panel-primary" id="cvs-connection-settings">
	<div class="panel-heading">
		<h3 class="panel-title">Подключение к cvs</h3>
	</div>
	<div class="panel-body">
		<?php echo Form::open('gate/control', array('id' => 'cvs-settings-form')); ?>

		<div class="form-group">
			<label for="cvs_protocol">Протокол</label>
			<?php echo Form::select(
				'cvs_protocol',
				array('http' => 'http', 'https' => 'https'),
				$cvs_protocol,
				$protocol_attributes
			); ?>
			<?php if ( ! $cvs_can_edit) echo Form::hidden('cvs_protocol', $cvs_protocol); ?>
		</div>

		<div class="form-group">
			<label for="cvs_ip">IP адрес</label>
			<?php echo Form::input(
				'cvs_ip',
				$cvs_ip,
				$ip_attributes
			); ?>
		</div>

		<div class="form-group">
			<label for="cvs_port">Порт</label>
			<?php
			$port_attributes = array(
				'id' => 'cvs_port',
				'class' => 'form-control',
				'type' => 'number',
				'step' => '1',
				'min' => '1',
				'max' => '65535',
				'required' => 'required',
				'style' => 'display: inline-block; width: 200px; vertical-align: middle;',
			);
			if ($cvs_protocol === 'https')
			{
				$port_attributes['readonly'] = 'readonly';
				$port_attributes['aria-readonly'] = 'true';
			}
			if ( ! $cvs_can_edit)
			{
				$port_attributes['readonly'] = 'readonly';
				$port_attributes['aria-readonly'] = 'true';
			}
			echo Form::input('cvs_port', $cvs_port, $port_attributes);
			?>
			<span id="cvs_port_hint" class="help-block" style="display: inline-block; margin: 0 0 0 10px; vertical-align: middle;">Обычно указывают 80 или 8080</span>
		</div>

		<div class="form-group">
			<label for="cvs_url">Путь</label>
			<?php echo Form::input(
				'cvs_url',
				$cvs_url,
				$url_attributes
			); ?>
		</div>

		<div class="form-group" style="margin-top: 15px;">
			<?php if ($cvs_can_edit) echo Form::button('todo', 'Сохранить', array('id' => 'cvs-save', 'type' => 'submit', 'value' => 'save_cvs', 'class' => 'btn btn-success')); ?>
			<?php echo Form::button('todo', 'Проверить подключение', array('id' => 'cvs-check', 'type' => 'submit', 'value' => 'check_cvs', 'class' => 'btn btn-default', 'style' => 'margin-left: 6px;')); ?>
			<span id="cvs-check-result" style="margin-left: 10px; font-weight: bold;"></span>
		</div>
		<?php echo Form::close(); ?>
	</div>
</div>

<script type="text/javascript">
(function () {
	var cvsCanEdit = <?php echo $cvs_can_edit ? 'true' : 'false'; ?>;

	function initCvsConnectionSettings() {
		var protocol = document.getElementById('cvs_protocol');
		var port = document.getElementById('cvs_port');
		if (!protocol || !port) {
			return;
		}

		var lastHttpPort = protocol.value === 'http' ? port.value : '80';

		function setReadonly(readonly) {
			if (readonly || !cvsCanEdit) {
				port.setAttribute('readonly', 'readonly');
				port.setAttribute('aria-readonly', 'true');
			} else {
				port.removeAttribute('readonly');
				port.removeAttribute('aria-readonly');
			}
		}

		function syncPort(rememberHttpPort) {
			if (protocol.value === 'https') {
				if (rememberHttpPort && !port.readOnly && port.value !== '') {
					lastHttpPort = port.value;
				}
				port.value = '443';
				port.readOnly = true;
				setReadonly(true);
			} else {
				if (port.readOnly || port.value === '443') {
					port.value = lastHttpPort || '80';
				}
				port.readOnly = false;
				setReadonly(false);
			}
		}

		protocol.addEventListener('change', function () {
			syncPort(true);
		});

		port.addEventListener('input', function () {
			if (protocol.value === 'http') {
				lastHttpPort = port.value;
			}
		});

		syncPort(false);

		var form = document.getElementById('cvs-settings-form');
		var checkButton = document.getElementById('cvs-check');
		var result = document.getElementById('cvs-check-result');
		if (!form || !checkButton || !result) {
			return;
		}

		function showResult(message, ok) {
			result.textContent = message;
			result.style.color = ok ? '#3c763d' : '#a94442';
		}

		checkButton.addEventListener('click', function (event) {
			event.preventDefault();

			if (form.reportValidity ? !form.reportValidity() : !form.checkValidity()) {
				return;
			}

			var names = ['cvs_protocol', 'cvs_ip', 'cvs_port', 'cvs_url'];
			var parts = ['todo=' + encodeURIComponent('check_cvs')];
			for (var i = 0; i < names.length; i++) {
				var field = document.getElementById(names[i]);
				parts.push(encodeURIComponent(names[i]) + '=' + encodeURIComponent(field ? field.value : ''));
			}

			var xhr = new XMLHttpRequest();
			xhr.open('POST', form.getAttribute('action'), true);
			xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
			xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
			xhr.setRequestHeader('Accept', 'application/json');

			checkButton.disabled = true;
			showResult('Проверка...', true);

			xhr.onreadystatechange = function () {
				if (xhr.readyState !== 4) {
					return;
				}

				checkButton.disabled = false;

				var ok = false;
				var message = 'Ошибка подключения';

				if (xhr.status >= 200 && xhr.status < 300) {
					try {
						var response = JSON.parse(xhr.responseText);
						if (response && response.message) {
							message = response.message;
							ok = response.status === 'ok';
						}
					} catch (e) {
						ok = false;
						message = 'Ошибка подключения';
					}
				}

				showResult(message, ok);
			};

			xhr.onerror = function () {
				checkButton.disabled = false;
				showResult('Ошибка подключения', false);
			};

			xhr.send(parts.join('&'));
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initCvsConnectionSettings);
	} else {
		initCvsConnectionSettings();
	}
})();
</script>
