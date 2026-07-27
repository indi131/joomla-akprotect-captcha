<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  Captcha.Akprotect
 * @copyright   Copyright (C) 2026 Autokraski Kaliningrad
 * @license     GNU General Public License version 2 or later
 */

defined('_JEXEC') or die;

/**
 * Плагин капчи: Yandex SmartCaptcha + простая математическая капча.
 *
 * @since  1.0.0
 */
class PlgCaptchaAkprotect extends JPlugin
{
	const YANDEX_SCRIPT = 'https://smartcaptcha.cloud.yandex.ru/captcha.js';
	const YANDEX_VERIFY = 'https://smartcaptcha.cloud.yandex.ru/validate';
	const TOKEN_FIELD   = 'smart-token';
	const SESSION_KEY   = 'akprotect_captcha';
	const FIELD_ANSWER  = 'akprotect_answer';
	const FIELD_ID      = 'akprotect_id';

	/**
	 * @param   string  $id
	 *
	 * @return  boolean
	 */
	public function onInit($id = 'akprotect_1')
	{
		$doc = JFactory::getDocument();
		$mode = $this->params->get('mode', 'custom');

		$css = JUri::root(true) . '/plugins/captcha/akprotect/media/css/akprotect.css?v=1.0.5';
		$doc->addStyleSheet($css);

		if ($mode === 'yandex')
		{
			$doc->addScript(self::YANDEX_SCRIPT, 'text/javascript', true, true);
		}
		else
		{
			JHtml::_('jquery.framework');
			$js = JUri::root(true) . '/plugins/captcha/akprotect/media/js/akprotect.js?v=1.0.5';
			$doc->addScript($js);
		}

		return true;
	}

	/**
	 * @param   string  $name
	 * @param   string  $id
	 * @param   string  $class
	 *
	 * @return  string
	 */
	public function onDisplay($name = 'akprotect', $id = 'akprotect_1', $class = '')
	{
		$mode = $this->params->get('mode', 'custom');

		if ($mode === 'yandex')
		{
			return $this->displayYandex($id, $class);
		}

		return $this->displayCustom($id, $class);
	}

	/**
	 * @param   string|null  $code
	 *
	 * @return  boolean
	 *
	 * @throws  RuntimeException
	 */
	public function onCheckAnswer($code = null)
	{
		$mode = $this->params->get('mode', 'custom');

		if ($mode === 'yandex')
		{
			return $this->checkYandex($code);
		}

		return $this->checkCustom($code);
	}

	/**
	 * AJAX: обновить простую капчу.
	 * URL: index.php?option=com_ajax&plugin=akprotect&group=captcha&format=json
	 *
	 * @return  void
	 */
	public function onAjaxAkprotect()
	{
		$app = JFactory::getApplication();
		$challenge = $this->createCustomChallenge();

		$app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
		echo json_encode(
			array(
				'ok'         => true,
				'id'         => $challenge['id'],
				'question'   => $challenge['question'],
				'label'      => 'Решите пример',
				'placeholder'=> 'Ответ',
			)
		);
		$app->close();
	}

	/**
	 * HTML виджета Yandex SmartCaptcha.
	 *
	 * @param   string  $id
	 * @param   string  $class
	 *
	 * @return  string
	 */
	protected function displayYandex($id, $class)
	{
		$siteKey = trim((string) $this->params->get('yandex_client_key', ''));

		if ($siteKey === '')
		{
			return '<div class="akprotect-error">Укажите ключ клиента Yandex SmartCaptcha в настройках плагина.</div>';
		}

		$invisible = (int) $this->params->get('yandex_invisible', 0);
		$hl = $this->params->get('yandex_hl', 'ru');
		$cls = trim('smart-captcha akprotect-yandex ' . $class);

		$html  = '<div class="akprotect-wrap akprotect-yandex-wrap">';
		$html .= '<div id="' . htmlspecialchars($id, ENT_QUOTES, 'UTF-8') . '"';
		$html .= ' class="' . htmlspecialchars($cls, ENT_QUOTES, 'UTF-8') . '"';
		$html .= ' style="height:100px"';
		$html .= ' data-sitekey="' . htmlspecialchars($siteKey, ENT_QUOTES, 'UTF-8') . '"';
		$html .= ' data-hl="' . htmlspecialchars($hl, ENT_QUOTES, 'UTF-8') . '"';

		if ($invisible)
		{
			$html .= ' data-invisible="true"';
		}

		$html .= '></div>';
		$html .= '<noscript><p>Для отправки формы включите JavaScript и пройдите проверку «Я не робот».</p></noscript>';
		$html .= '</div>';

		return $html;
	}

	/**
	 * HTML простой математической капчи.
	 *
	 * @param   string  $id
	 * @param   string  $class
	 *
	 * @return  string
	 */
	protected function displayCustom($id, $class)
	{
		$challenge = $this->createCustomChallenge();
		$fieldId = htmlspecialchars($id, ENT_QUOTES, 'UTF-8');
		$cls = htmlspecialchars(trim('akprotect-custom ' . $class), ENT_QUOTES, 'UTF-8');
		$qid = htmlspecialchars($challenge['id'], ENT_QUOTES, 'UTF-8');
		$question = htmlspecialchars($challenge['question'], ENT_QUOTES, 'UTF-8');
		$ajaxUrl = JUri::root() . 'index.php?option=com_ajax&plugin=akprotect&group=captcha&format=json';

		$html  = '<div class="akprotect-wrap ' . $cls . '" id="' . $fieldId . '" data-ajax="' . htmlspecialchars($ajaxUrl, ENT_QUOTES, 'UTF-8') . '">';
		$html .= '<label class="akprotect-label" for="' . $fieldId . '_answer">Защита от спама: решите пример</label>';
		$html .= '<div class="akprotect-row">';
		$html .= '<span class="akprotect-question" data-role="question">' . $question . '</span>';
		$html .= '<span class="akprotect-eq">=</span>';
		$html .= '<input type="text" name="' . self::FIELD_ANSWER . '" id="' . $fieldId . '_answer" class="akprotect-input"';
		$html .= ' value="" autocomplete="off" inputmode="numeric" required aria-required="true" placeholder="Ответ" />';
		$html .= '<input type="hidden" name="' . self::FIELD_ID . '" value="' . $qid . '" data-role="id" />';
		$html .= '<button type="button" class="akprotect-refresh" title="Обновить пример" aria-label="Обновить пример" data-role="refresh">↻</button>';
		$html .= '</div>';
		$html .= '<div class="akprotect-hint">Введите результат вычисления</div>';
		$html .= '</div>';

		return $html;
	}

	/**
	 * Проверка Yandex SmartCaptcha.
	 *
	 * @param   string|null  $code
	 *
	 * @return  boolean
	 *
	 * @throws  RuntimeException
	 */
	protected function checkYandex($code = null)
	{
		$app = JFactory::getApplication();
		$input = $app->input;
		$token = $code !== null && $code !== '' ? $code : $input->get(self::TOKEN_FIELD, '', 'raw');

		if ($token === '')
		{
			// Иногда токен передают иначе (AJAX-формы)
			$token = $input->get('smart_token', '', 'raw');
		}

		if ($token === '')
		{
			throw new RuntimeException('Пройдите проверку «Я не робот».');
		}

		$secret = trim((string) $this->params->get('yandex_server_key', ''));

		if ($secret === '')
		{
			throw new RuntimeException('Не задан серверный ключ Yandex SmartCaptcha.');
		}

		$ip = $this->getClientIp();
		$post = http_build_query(
			array(
				'secret' => $secret,
				'token'  => $token,
				'ip'     => $ip,
			)
		);

		$response = null;
		$httpCode = 0;

		if (function_exists('curl_init'))
		{
			$ch = curl_init(self::YANDEX_VERIFY);
			curl_setopt($ch, CURLOPT_POST, true);
			curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_TIMEOUT, 3);
			curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
			curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
			curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/x-www-form-urlencoded'));
			$response = curl_exec($ch);
			$httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
			curl_close($ch);
		}
		else
		{
			$ctx = stream_context_create(
				array(
					'http' => array(
						'method'  => 'POST',
						'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
						'content' => $post,
						'timeout' => 3,
					),
				)
			);
			$response = @file_get_contents(self::YANDEX_VERIFY, false, $ctx);
			$httpCode = 200;
		}

		// Рекомендация Яндекса: при сетевой ошибке не блокировать сайт
		if ($response === false || $response === null || ($httpCode !== 0 && $httpCode !== 200))
		{
			return true;
		}

		$data = json_decode($response, true);

		if (!is_array($data) || !isset($data['status']))
		{
			return true;
		}

		if ($data['status'] !== 'ok')
		{
			throw new RuntimeException('Проверка Yandex SmartCaptcha не пройдена. Попробуйте ещё раз.');
		}

		return true;
	}

	/**
	 * Проверка простой капчи.
	 *
	 * @param   string|null  $code
	 *
	 * @return  boolean
	 *
	 * @throws  RuntimeException
	 */
	protected function checkCustom($code = null)
	{
		$app = JFactory::getApplication();
		$input = $app->input;
		$session = JFactory::getSession();

		$answer = $code !== null && $code !== '' ? $code : $input->get(self::FIELD_ANSWER, '', 'string');
		$cid = $input->get(self::FIELD_ID, '', 'string');

		if ($answer === '' || $cid === '')
		{
			throw new RuntimeException('Введите ответ на пример (защита от спама).');
		}

		$store = $session->get(self::SESSION_KEY, array());

		if (!is_array($store) || !isset($store[$cid]))
		{
			throw new RuntimeException('Капча устарела. Обновите пример и попробуйте снова.');
		}

		$expected = (string) $store[$cid]['answer'];
		$created = (int) $store[$cid]['created'];

		// Одноразовое использование
		unset($store[$cid]);
		$session->set(self::SESSION_KEY, $store);

		$maxAge = (int) $this->params->get('custom_ttl', 600);

		if ($maxAge > 0 && (time() - $created) > $maxAge)
		{
			throw new RuntimeException('Время на решение примера истекло. Обновите капчу.');
		}

		$normalize = function ($v)
		{
			$v = trim((string) $v);
			$v = str_replace(array(' ', ',', '٫'), array('', '.', '.'), $v);

			return $v;
		};

		if ($normalize($answer) !== $normalize($expected))
		{
			throw new RuntimeException('Неверный ответ на пример. Попробуйте ещё раз.');
		}

		return true;
	}

	/**
	 * Создаёт новый пример и сохраняет в сессию.
	 *
	 * @return  array
	 */
	protected function createCustomChallenge()
	{
		$session = JFactory::getSession();
		$ops = $this->params->get('custom_ops', 'add,sub');

		if (!is_array($ops))
		{
			$ops = array_filter(array_map('trim', explode(',', (string) $ops)));
		}

		if (empty($ops))
		{
			$ops = array('add');
		}

		$op = $ops[array_rand($ops)];
		$min = max(1, (int) $this->params->get('custom_min', 1));
		$max = max($min, (int) $this->params->get('custom_max', 9));

		$a = mt_rand($min, $max);
		$b = mt_rand($min, $max);

		switch ($op)
		{
			case 'mul':
				$a = mt_rand($min, min(9, $max));
				$b = mt_rand($min, min(9, $max));
				$question = $a . ' × ' . $b;
				$answer = $a * $b;
				break;

			case 'sub':
				if ($a < $b)
				{
					$t = $a;
					$a = $b;
					$b = $t;
				}
				$question = $a . ' − ' . $b;
				$answer = $a - $b;
				break;

			case 'add':
			default:
				$question = $a . ' + ' . $b;
				$answer = $a + $b;
				break;
		}

		$id = md5(uniqid('akp', true) . mt_rand());
		$store = $session->get(self::SESSION_KEY, array());

		if (!is_array($store))
		{
			$store = array();
		}

		// Чистим старые
		$now = time();
		$ttl = (int) $this->params->get('custom_ttl', 600);

		foreach ($store as $k => $row)
		{
			if (!isset($row['created']) || ($now - (int) $row['created']) > $ttl)
			{
				unset($store[$k]);
			}
		}

		$store[$id] = array(
			'answer'  => (string) $answer,
			'created' => $now,
		);
		$session->set(self::SESSION_KEY, $store);

		return array(
			'id'       => $id,
			'question' => $question,
			'answer'   => (string) $answer,
		);
	}

	/**
	 * @return  string
	 */
	protected function getClientIp()
	{
		$ip = '';

		if (class_exists('Joomla\\Utilities\\IpHelper'))
		{
			$ip = \Joomla\Utilities\IpHelper::getIp();
		}

		if ($ip === '' || $ip === null)
		{
			$ip = JFactory::getApplication()->input->server->get('REMOTE_ADDR', '0.0.0.0', 'string');
		}

		return (string) $ip;
	}
}
