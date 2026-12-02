# Installation and upgrades

## Requirements

- FreePBX 16 or 17 with the built-in **CDR Reports** module enabled.
- PHP 7.4 or newer and a MySQL or MariaDB database using the FreePBX CDR schema.
- Recording files readable by the web server account, typically `asterisk`.
- For MP3 conversion, FFmpeg with `libmp3lame`, GNU `timeout`, and the PHP `proc_open` function.

Choose the package that matches the FreePBX major version. Test unverified distributions on a staging PBX before deploying them to production.

## Install and grant access

1. Open **Admin → Module Admin → Upload Modules** and upload `ricercachiamate-16.0.3.tgz` or `ricercachiamate-17.0.3.tgz`.
2. Select **Ricerca chiamate** in Module Admin, choose **Install**, and confirm.
3. For restricted administrative profiles, grant both **Ricerca chiamate** and **CDR Reports**. Together, these permissions give access to all available calls and recordings on that PBX. An extension-scoped UCP account does not grant access to this page.
4. Open **Reports → Ricerca chiamate** and test a known call, its recording, and the CSV and print exports.

The release packages are unsigned. Keep FreePBX module signature verification enabled. [Sangoma module signing documentation](https://sangomakb.atlassian.net/wiki/spaces/PG/pages/26477136)

## Optional configuration

The module uses the database configured in FreePBX CDR and the recording directory set by `MIXMON_DIR`. It falls back to the `monitor` subdirectory of `ASTSPOOLDIR`. For overrides, create `/etc/freepbx-ricerca-chiamate.php`. Give root ownership and grant read access to the web server group.

```php
<?php
return [
    'timezone' => 'Europe/Rome',
    'recordings' => '/var/spool/asterisk/monitor',
    'ffmpeg' => '/usr/bin/ffmpeg',
];
```

Include only the settings you want to override. The module derives the time zone from `/etc/localtime` when it is a symbolic link into the system time zone database. Otherwise, it uses the PHP time zone unless an override is set.

## Upgrade or uninstall

Upload the new package in Module Admin and choose **Upgrade**. To remove the module, choose **Uninstall** or **Remove**. The underlying CDRs, CEL events, and recording files are retained. The optional configuration file in `/etc` can be kept for a future installation.
