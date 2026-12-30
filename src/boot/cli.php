<?php
/**
 * Runs a command. The file zlight of the project loads it, in the global scope: $app, $config and $argv are read from there
 */
if (($argv[1] ?? "") === "work:one" && function_exists("pcntl_signal")) foreach ([SIGINT, SIGTERM, SIGHUP] as $signal) pcntl_signal($signal, SIG_IGN); //the worker decides when a job ends
chdir(appRoot()); //so that it runs from any folder, as a cron job does
ini_set("zend.exception_ignore_args", "1"); //no passwords or secrets in a trace

require_once(__DIR__."/../functions/replaceable.php");
require_once(__DIR__."/../core/Console.php"); //not in the class list, so that a project may have a Console of its own

$config = require_once(appRoot()."/config/app.php");
prepareConfig($config);
setupTesting($config);
ErrorHandler::$json = !isWebProject($config); //for ErrorHandler::respond() in a command or a job

$console = new Console(new FileSystem($config->envFile), new App(null, null, $config));
?>
