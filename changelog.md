# Version 1.1.0

## Fixed
- The `create:` commands and `export:data` ended with a PHP error when their folder was missing, such as after a `git clone`, since git does not keep an empty folder. They make the folder now, and say so plainly when a file cannot be written
- `export:data` changed what it wrote. Empty text became `NULL`, a backslash was lost or broke the import, long numbers in `float` and `double` columns were cut, and with `DB_CHARSET = utf8` an emoji became `?`. Text made for it could run as SQL during the import. **Export again** any file you keep in `setup/data`
- `export:data` wrote files that could not be imported for tables with binary or generated columns, or with an `enum` or `set` that has `int` in one of its values
- `import:data` dropped a line of text that starts with `--`, gave a row with the id 0 a new id, and refused dates such as `0000-00-00`
- `build:schema` ended with a PHP error when a project had no `setup/schemas` folder, and took any file in it for a schema, such as `.gitkeep`

## Changed
- `import:data` saves the rows of the table in `setup/data` first, so that folder must be writable. When the import fails it says why, how to put the rows back, and ends with the exit code 1. It was silent, and the rows were lost
- `import:data` runs one statement at a time, so text in a data file cannot bring a second one
- Tables of any size can be moved. `export:data` writes row by row, with a new `INSERT` for each megabyte, and replaces a file only once the new one is whole. A version before 1.1.0 cannot import a file with more than one, so update the other machine too

# Version 1.0.1

## Fixed
- `DB_SSL = true` ended every database connection with a PHP error. This was so in earlier versions of both frameworks too
- A project with a function of its own named `t()`, `dd()` or `dump()`, or a class named `Console` or `CLIColors`, did not start
- In an API, `ErrorHandler::respond()` and `httpTerminate()` answered with a page, not JSON, in a command, a job or a test
- A `miscFiles` entry for PHP settings that no longer exist put a warning in every response. The settings of the framework are used, and the log says so
- An API in a folder with `/templates/` in its path got the templates of a site

## Changed
- The `create:` commands refuse a name that belongs to a class of the framework or of PHP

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
