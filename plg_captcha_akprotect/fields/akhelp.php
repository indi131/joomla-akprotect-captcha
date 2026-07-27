<?php
/**
 * Поле «Инструкция» в настройках плагина (без языковых файлов).
 *
 * @package  Joomla.Plugin
 */

defined('_JEXEC') or die;

JFormHelper::loadFieldClass('note');

/**
 * HTML-инструкция прямо во вкладке плагина.
 */
class JFormFieldAkhelp extends JFormField
{
	protected $type = 'Akhelp';

	/**
	 * @return  string
	 */
	protected function getInput()
	{
		ob_start();
		?>
		<style>
			.akhelp-box{max-width:920px;line-height:1.55;font-size:13px;color:#222}
			.akhelp-box h3{margin:18px 0 8px;font-size:16px;border-bottom:1px solid #ddd;padding-bottom:4px}
			.akhelp-box h4{margin:14px 0 6px;font-size:14px}
			.akhelp-box ol,.akhelp-box ul{margin:0 0 10px 18px}
			.akhelp-box code,.akhelp-box pre{background:#f5f5f5;border:1px solid #e3e3e3;border-radius:3px}
			.akhelp-box code{padding:1px 5px;font-size:12px}
			.akhelp-box pre{padding:10px 12px;overflow:auto;white-space:pre-wrap;font-size:12px}
			.akhelp-box .warn{background:#fff8e5;border-left:4px solid #f0ad4e;padding:8px 12px;margin:10px 0}
			.akhelp-box .ok{background:#eef9f0;border-left:4px solid #5cb85c;padding:8px 12px;margin:10px 0}
		</style>
		<div class="akhelp-box">
			<div class="ok">
				Плагин: <strong>CAPTCHA - Yandex SmartCaptcha / Простая</strong> (элемент <code>akprotect</code>).<br/>
				Сейчас по умолчанию работает <strong>простая математическая капча</strong>. Режим Yandex включается после ввода ключей.
			</div>

			<h3>1. Установка и общая настройка Joomla</h3>
			<ol>
				<li>Расширения → Управление → Установить → загрузите ZIP плагина.</li>
				<li>Расширения → Плагины → найдите <strong>«CAPTCHA - Yandex SmartCaptcha / Простая»</strong>.</li>
				<li>Включите плагин (Состояние: Включено).</li>
				<li>Тип капчи: <strong>Простая капча</strong> (пока нет ключей Yandex).</li>
				<li>Система → Общие настройки → вкладка «Сайт» → поле <strong>«CAPTCHA по умолчанию»</strong> → выберите этот плагин → Сохранить.</li>
			</ol>

			<h3>2. Модуль Call Me Back Form (<code>mod_call_me_back_form</code>)</h3>
			<p>Модуль <strong>не использует</strong> стандартную капчу Joomla — письма уходят из шаблона <code>tmpl/default.php</code> без проверки. Нужна правка шаблона.</p>
			<h4>2.1. Файл</h4>
			<p><code>modules/mod_call_me_back_form/tmpl/default.php</code></p>
			<p class="warn">Перед правкой сделайте копию файла. Либо используйте уже подготовленный патч с сервера (если установлен вместе с плагином).</p>

			<h4>2.2. Вывод капчи в форме</h4>
			<p>Перед кнопкой «Отправить» (перед <code>&lt;input type="submit" ...&gt;</code>) вставьте:</p>
			<pre><?php echo htmlspecialchars("<?php
JPluginHelper::importPlugin('captcha');
\$dispatcher = JEventDispatcher::getInstance();
\$dispatcher->trigger('onInit', array('cmbf_akprotect_' . \$id_module));
\$captchaHtml = JCaptcha::getInstance('akprotect')->display('akprotect', 'cmbf_akprotect_' . \$id_module, 'required');
echo '<div class=\"cmbf-field-container cmbf-captcha\">' . \$captchaHtml . '</div>';
?>", ENT_QUOTES, 'UTF-8'); ?></pre>

			<h4>2.3. Проверка перед отправкой письма</h4>
			<p>В начале блока <code>if($_POST["cmbf-phone-".$id_module])</code> добавьте:</p>
			<pre><?php echo htmlspecialchars("<?php
try {
    JPluginHelper::importPlugin('captcha');
    \$ok = JCaptcha::getInstance('akprotect')->checkAnswer(null);
    if (!\$ok) {
        return;
    }
} catch (Exception \$e) {
    echo '<div class=\"cmbf-error\" style=\"color:red\">' . htmlspecialchars(\$e->getMessage()) . '</div>';
    return;
}
?>", ENT_QUOTES, 'UTF-8'); ?></pre>

			<h4>2.4. AJAX-отправка</h4>
			<p>Форма шлёт данные через <code>form.serialize()</code> — поля капчи уйдут автоматически. Дополнительно в JS перед <code>ajaxsendmessage()</code> можно проверить, что поле ответа не пустое.</p>

			<h3>3. Компонент QuickForm 3 (<code>com_qf3</code>)</h3>
			<p>В редакторе проекта формы добавьте поле типа <strong>recaptcha</strong> (штатный тип QF3). Сам QF3 жёстко обращается к плагину <code>recaptcha</code>, поэтому нужны небольшие правки ядра QF3.</p>

			<h4>3.1. Файл отображения</h4>
			<p><code>components/com_qf3/classes/buildform.php</code> — метод <code>qRecaptcha()</code> заменить на вызов нашего плагина:</p>
			<pre><?php echo htmlspecialchars("protected function qRecaptcha(\$field, \$id)
{
    \$html = '';
    if (\$this->user->get('guest') || ! \$this->get('show', \$field)) {
        JPluginHelper::importPlugin('captcha');
        \$plugin = JFactory::getConfig()->get('captcha');
        if (empty(\$plugin) || \$plugin === '0') {
            \$plugin = 'akprotect';
        }
        \$captcha = JCaptcha::getInstance(\$plugin);
        \$captcha->initialise('qf_akprotect_' . \$id);
        \$html .= '<div class=\"qf3 qfcaptcha' . \$this->boxClass(\$field) . '\">';
        \$html .= \$this->getLabel(\$field);
        \$html .= \$captcha->display('akprotect', 'qf_akprotect_' . \$id, 'required');
        \$html .= '</div>';
    }
    return \$html;
}", ENT_QUOTES, 'UTF-8'); ?></pre>

			<h4>3.2. Файл проверки</h4>
			<p><code>components/com_qf3/classes/buildemail.php</code> — метод <code>getRecaptcha()</code>:</p>
			<pre><?php echo htmlspecialchars("protected function getRecaptcha(\$field)
{
    if (\$this->ajaxform && \$this->app->input->get('mod') != 'qfajax') {
        return;
    }
    if (\$this->user->get('guest') || ! \$this->get('show', \$field)) {
        \$plugin = JFactory::getConfig()->get('captcha');
        if (empty(\$plugin) || \$plugin === '0') {
            \$plugin = 'akprotect';
        }
        try {
            \$captcha = JCaptcha::getInstance(\$plugin);
            if (!\$captcha->checkAnswer(null)) {
                \$this->errormes[] = 'Капча не пройдена';
            }
        } catch (Exception \$e) {
            \$this->errormes[] = \$e->getMessage();
        }
    }
}", ENT_QUOTES, 'UTF-8'); ?></pre>

			<h4>3.3. В админке QuickForm</h4>
			<ol>
				<li>Компоненты → QuickForm 3 → откройте нужный проект формы.</li>
				<li>Добавьте поле типа <strong>recaptcha</strong> (после патча оно покажет нашу капчу).</li>
				<li>Сохраните и проверьте отправку формы на сайте.</li>
			</ol>
			<div class="warn">После обновления QuickForm правки в <code>buildform.php</code> / <code>buildemail.php</code> могут сброситься — их нужно повторить или держать патч.</div>

			<h3>4. One Page Checkout (<code>com_onepage</code>, RuposTel)</h3>
			<p>OPC умеет показывать капчу, но по умолчанию вызывает <code>JCaptcha::getInstance('recaptcha')</code>. Нужно переключить на плагин по умолчанию / <code>akprotect</code>.</p>

			<h4>4.1. Файл</h4>
			<p><code>components/com_onepage/helpers/captcha.php</code></p>
			<p>Найдите строку:</p>
			<pre>$captcha = JCaptcha::getInstance('recaptcha');</pre>
			<p>Замените на:</p>
			<pre><?php echo htmlspecialchars("\$plugin = JFactory::getConfig()->get('captcha');
if (empty(\$plugin) || \$plugin === '0') {
    \$plugin = 'akprotect';
}
\$captcha = JCaptcha::getInstance(\$plugin);", ENT_QUOTES, 'UTF-8'); ?></pre>

			<h4>4.2. Включение в настройках OPC</h4>
			<ol>
				<li>Компоненты → One Page Checkout → Configuration.</li>
				<li>Включите капчу для гостей и/или авторизованных (параметры вроде <code>enable_captcha_unlogged</code> / <code>enable_captcha_logged</code>).</li>
				<li>Убедитесь, что в Общих настройках Joomla выбран плагин <strong>akprotect</strong>.</li>
				<li>Проверьте оформление заказа: капча должна появиться перед подтверждением.</li>
			</ol>

			<h3>5. Подключение Yandex SmartCaptcha (когда появятся ключи)</h3>
			<ol>
				<li>Создайте капчу в <a href="https://console.yandex.cloud/" target="_blank">Yandex Cloud Console</a> → SmartCaptcha.</li>
				<li>В списке сайтов укажите домен вашего сайта.</li>
				<li>Скопируйте <strong>ключ клиента</strong> (ysc1_…) и <strong>ключ сервера</strong> (ysc2_…).</li>
				<li>В настройках этого плагина: Тип = <strong>Yandex SmartCaptcha</strong>, вставьте оба ключа, сохраните.</li>
				<li>Проверка токена идёт на <code>https://smartcaptcha.cloud.yandex.ru/validate</code> (документация Яндекса).</li>
			</ol>

			<h3>6. Проверка работы</h3>
			<ul>
				<li>Откройте форму в режиме инкогнито.</li>
				<li>Отправьте без ответа капчи — должна быть ошибка.</li>
				<li>Отправьте с верным ответом — заявка/заказ должны уйти.</li>
				<li>Для простой капчи нажмите «↻» — пример должен обновиться.</li>
			</ul>

			<div class="ok">
				Если нужна помощь с установкой патчей на сервер — патчи лежат рядом с дистрибутивом плагина в папке <code>patches/</code>.
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * @return  string
	 */
	protected function getLabel()
	{
		return '';
	}
}
