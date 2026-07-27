# Дополнительные заметки

Подробная инструкция — в корневом [README.md](../README.md).

Сниппеты патчей — в [../patches/](../patches/).

## Сборка ZIP для Joomla

Из корня репозитория (PowerShell):

```powershell
Compress-Archive -Path plg_captcha_akprotect\* -DestinationPath plg_captcha_akprotect_1.0.0.zip -Force
```

В ZIP должны лежать файлы **сразу в корне архива** (`akprotect.xml`, `akprotect.php`, …), без лишней вложенной папки с другим именем — либо в стандартной структуре папки плагина `akprotect/`, в зависимости от того, как установщик ожидает пакет.  
Для Joomla plugin ZIP обычно содержит `akprotect.xml` в корне архива вместе с остальными файлами плагина (как в каталоге `plg_captcha_akprotect/`).
