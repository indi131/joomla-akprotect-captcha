# CAPTCHA — Yandex SmartCaptcha / Простая (akprotect)

Плагин капчи для **Joomla 3.10** и **VirtueMart**: простая математическая защита «из коробки» и каркас **Yandex SmartCaptcha** (для сайтов в РФ, где Google reCAPTCHA недоступна).

[![Joomla](https://img.shields.io/badge/Joomla-3.10-orange?logo=joomla)](https://www.joomla.org/)
[![License: GPL v2](https://img.shields.io/badge/License-GPL%20v2-blue.svg)](LICENSE)
[![Captcha](https://img.shields.io/badge/plugin-akprotect-0e7c66)](#)

---

## Зачем это нужно

Google reCAPTCHA часто не работает у пользователей из РФ. Плагин даёт два режима:

| Режим | Когда использовать |
|--------|-------------------|
| **Простая капча** | Сразу после установки: пример вроде `5 − 2 = ?` |
| **Yandex SmartCaptcha** | Когда появятся ключи из Yandex Cloud |

Элемент плагина: `akprotect`.

---

## Возможности

- Математическая капча (сложение / вычитание / умножение)
- Обновление примера по кнопке ↻ (AJAX через `com_ajax`)
- Блокировка кнопки «Отправить», пока ответ не введён
- Понятные ошибки на русском без языковых файлов
- Каркас Yandex SmartCaptcha (`smartcaptcha.cloud.yandex.ru`)
- Интеграции под типичный стек VM-магазина:
  - Call Me Back Form (`mod_call_me_back_form`)
  - QuickForm 3 (`com_qf3`)
  - One Page Checkout (`com_onepage`)
  - Отзывы (`com_testimonies`)

---

## Состав репозитория

```text
plg_captcha_akprotect/     # исходники плагина
patches/                   # сниппеты правок для QF3 / OPC
docs/                      # дополнительные заметки
LICENSE                    # GPL-2.0-or-later
README.md                  # эта инструкция
```

Готовый ZIP для установки через админку можно собрать из папки `plg_captcha_akprotect/`  
(структура: `akprotect.php`, `akprotect.xml`, `media/`, `fields/`).

---

## Быстрый старт

### 1. Установка

1. Упакуйте папку плагина в ZIP **или** используйте готовый архив.
2. В админке: **Расширения → Управление → Установить**.
3. **Расширения → Плагины** → найдите  
   **«CAPTCHA - Yandex SmartCaptcha / Простая»** → **Включить**.
4. В настройках плагина оставьте тип: **Простая капча**.
5. **Система → Общие настройки → Сайт → CAPTCHA по умолчанию** → выберите этот плагин → **Сохранить**.

> Если `configuration.php` недоступен для записи, формы всё равно могут работать: интеграции делают fallback на `akprotect`, когда глобальная капча пустая или `0`.

### 2. Проверка

1. Откройте сайт в режиме инкогнито.
2. Найдите форму с капчей.
3. Без ответа — отправка не должна пройти.
4. С верным ответом — заявка / заказ уходят.
5. Кнопка ↻ должна менять пример.

---

## Настройки плагина

### Основные

- **Тип капчи** — `custom` или `yandex`
- **Операции** — сложение, вычитание, умножение
- **Диапазон чисел** — по умолчанию 1…9
- **TTL примера** — по умолчанию 600 секунд (одноразовый ответ в сессии)

### Yandex SmartCaptcha

1. Создайте капчу в [Yandex Cloud Console](https://console.yandex.cloud/) → **SmartCaptcha**.
2. Укажите домен сайта.
3. Скопируйте:
   - **ключ клиента** (`ysc1_…`)
   - **ключ сервера** (`ysc2_…`) — никому не передавайте
4. В плагине: тип = **Yandex SmartCaptcha**, вставьте ключи, сохраните.
5. Проверка токена: `https://smartcaptcha.cloud.yandex.ru/validate`

Во вкладке **«Инструкция»** в настройках плагина есть краткая шпаргалка прямо в админке.

---

## Интеграции

Многие расширения Joomla/VM **жёстко** вызывают плагин `recaptcha`.  
Ниже — рабочие схемы подключения `akprotect`. Перед правками **делайте бэкап** файлов.

### A. Call Me Back Form (`mod_call_me_back_form`)

Модуль не использует штатную капчу Joomla — письма уходят из `tmpl/default.php`.

**Файл:** `modules/mod_call_me_back_form/tmpl/default.php`

**1) Вывод** — перед кнопкой отправки:

```php
<?php
JPluginHelper::importPlugin('captcha');
$captchaPlugin = JFactory::getConfig()->get('captcha');
if (empty($captchaPlugin) || $captchaPlugin === '0') {
    $captchaPlugin = 'akprotect';
}
$captcha = JCaptcha::getInstance($captchaPlugin);
$captcha->initialise('cmbf_akprotect_' . $id_module);
echo '<div class="cmbf-field-container cmbf-captcha">'
   . $captcha->display('akprotect', 'cmbf_akprotect_' . $id_module, 'required')
   . '</div>';
?>
```

**2) Проверка** — в начале `if ($_POST['cmbf-phone-'.$id_module])`:

```php
try {
    JPluginHelper::importPlugin('captcha');
    $captchaPlugin = JFactory::getConfig()->get('captcha');
    if (empty($captchaPlugin) || $captchaPlugin === '0') {
        $captchaPlugin = 'akprotect';
    }
    $captcha = JCaptcha::getInstance($captchaPlugin);
    if (!$captcha->checkAnswer(null)) {
        echo 'AKPROTECT_ERR:kapcha';
        return;
    }
} catch (Exception $e) {
    echo 'AKPROTECT_ERR:' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
    return;
}
// … отправка письма …
echo 'CMBF_OK';
return;
```

**Важно для AJAX:** форма часто получает в ответ HTML всей страницы.  
Не ищите в ответе класс `cmbf-error` — он есть в разметке формы всегда.  
Ориентируйтесь на маркеры `AKPROTECT_ERR` (ошибка) и `CMBF_OK` (успех).

---

### B. QuickForm 3 (`com_qf3`)

В редакторе формы добавьте поле типа **recaptcha**.  
Сам QF3 по умолчанию дергает Google — нужны правки:

| Файл | Метод |
|------|--------|
| `components/com_qf3/classes/buildform.php` | `qRecaptcha()` |
| `components/com_qf3/classes/buildemail.php` | `getRecaptcha()` |

Сниппеты — в [`patches/`](patches/).

Идея замены:

```php
$plugin = JFactory::getConfig()->get('captcha');
if (empty($plugin) || $plugin === '0') {
    $plugin = 'akprotect';
}
$captcha = JCaptcha::getInstance($plugin);
```

Для AJAX-ошибок удобно префиксовать сообщение `AKPROTECT_ERR:…`, чтобы фронтенд не показывал пустую модалку «Ошибка».

> После обновления QuickForm правки могут сброситься — повторите патч.

---

### C. One Page Checkout (`com_onepage`)

**Отображение:** `components/com_onepage/helpers/captcha.php`  
Замените `JCaptcha::getInstance('recaptcha')` на выбор плагина по умолчанию / `akprotect` (см. `patches/`).

**Включение в OPC:**

- `enable_captcha_unlogged = 1`
- `enable_captcha_logged = 1`  
  (через Configuration OPC; значения лежат в `opc_vm_config`)

**Проверка при checkout:** `components/com_onepage/controllers/opc.php` → `checkOPCCaptcha()`.

Плагин кидает `RuntimeException` при неверном ответе. Не вызывайте «голый» `trigger('onCheckAnswer')` без `try/catch` — получите **Error 0**.  
Правильно:

```php
try {
    $captcha = JCaptcha::getInstance($plugin);
    $ok = (bool) $captcha->checkAnswer(null);
} catch (Exception $e) {
    $ok = false;
    $errmsg = $e->getMessage();
}
```

Перед `returnTerminate()` убедитесь, что загружены `VmConfig` и корзина VirtueMart  
(в `checkout()` капча может проверяться **раньше**, чем `VmConfig::loadConfig()`).

---

### D. Отзывы (`com_testimonies`)

1. Параметр компонента **CAPTCHA** → `akprotect`.
2. В форме (`views/list/tmpl/default_form.php`) выводите через `JCaptcha::display(...)`.
3. В `controller.php` при `save` проверяйте `JCaptcha::checkAnswer(null)` (не `recaptcha_response_field`).

Модуль `mod_testimonies` обычно только показывает отзывы; форма — в компоненте.

---

## Как устроена простая капча

```text
Пользователь видит пример  →  вводит ответ
        ↓
Поля: akprotect_answer + akprotect_id (session)
        ↓
onCheckAnswer() сравнивает ответ, пример одноразовый
```

Клиентский JS: `plugins/captcha/akprotect/media/js/akprotect.js`  
Стили: `media/css/akprotect.css`

Глобальный объект `window.AkProtect`:

- `sync(form)` — разблокировать submit
- `refresh($wrap)` — новый пример
- `handleFail(form, msg)` — ошибка + новый пример
- `isCaptchaErrorHtml(html)` — только по маркеру `AKPROTECT_ERR` (не по тексту всей страницы)

---

## Частые проблемы

| Симптом | Причина | Что сделать |
|---------|---------|-------------|
| Капчи нет в корзине | OPC не включён / тема без `$captcha` | Включить `enable_captcha_*`, проверить тему OPC |
| **Ошибка 0** при checkout | Exception капчи без catch / VmConfig ещё не загружен | Патч `checkOPCCaptcha()` как выше |
| Call Me Back «не отправляет» при верном ответе | AJAX считает успех ошибкой из‑за `cmbf-error` в HTML | Маркеры `CMBF_OK` / `AKPROTECT_ERR` |
| После обновления QF3 снова Google | Перезаписаны `buildform.php` / `buildemail.php` | Повторить патч |
| Кнопка серая с замочком | Ответ пустой (так задумано) | Введите число — кнопка активируется |

---

## Требования

- Joomla **3.10.x**
- PHP с сессиями (для простой капчи)
- jQuery (обычно уже есть в шаблоне / JHtml)
- Для Yandex: исходящий HTTPS к `smartcaptcha.cloud.yandex.ru`

---

## Безопасность

- Не публикуйте **серверный** ключ Yandex.
- Не коммитьте `configuration.php`, SFTP-пароли, дампы продакшена.
- Простая капча — защита от массового спама, не замена WAF/антиботу для высоконагруженных атак.

---

## Лицензия

GNU General Public License v2 or later — см. [LICENSE](LICENSE).

---

## Авторы

Сделано для магазина на VirtueMart (Joomla 3) как замена Google reCAPTCHA.  
Pull requests с улучшениями интеграций приветствуются.
