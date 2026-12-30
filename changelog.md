# Version 1.0.0

The framework's own files, until now copied into every project, as one package for both frameworks. It is the code of Zion Light Web 2.1.0 and Zion Light API Server 1.2.0.

## Changed
- Keys missing from `config/app.php` get their defaults, so an older config keeps working after an update
- `maintenanceMode` and `maintenanceURL` are set in `config/app.php`, and no longer in `app/init.php`
- `httpTerminate()` answers a code that is not an error status with 500 in both frameworks, and keeps the message you give for any status
- `php zlight` shows the version of the core

## Fixed in the API server, as they were in the web version
- `create:schema`, `seed:db` and the other schema commands say what is wrong when the app has no database or the seeder no data
- The settings of a system application inside `app/data/` are found
