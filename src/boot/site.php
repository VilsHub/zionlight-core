<?php
/**
 * Answers a web request. app/init.php of the project loads it, in the global scope: $app and $config are read from there
 */
use vilshub\http\Request;
use vilshub\router\Router;

require_once(__DIR__."/../functions/replaceable.php");

$root = appRoot();

//A project without http/routes/pages.php is an API, and answers everything in JSON
ErrorHandler::listenForErrors();
ErrorHandler::$json = !is_file("{$root}/http/routes/pages.php") || Request::isFor("api", "api", 1); //for an error while config/app.php loads, which can name another pages file. Set again after it

//Load config files
$config = require_once("{$root}/config/app.php");
prepareConfig($config);
setupTesting($config);
setupLogging($config->logFile); //so that a mistake in the files below is logged too

//System applications
$systemAppsHandler = require_once("{$root}/config/applications.php");
$systemApp = Request::isForApplication($systemAppsHandler->ids) ? $systemAppsHandler->{Request::$id} : null;

//Decides how errors are answered: JSON for an API request, a page for any other
ErrorHandler::$json = $config->pagesFile === null || ($systemApp !== null
  ? Request::isFor("api", $systemApp->apiId, 2)
  : Request::isFor("api", $config->apiId, 1));

$app = new App(new Loader, new Router($config), $config);
$app->router->maintenanceMode = $config->maintenanceMode;
$app->router->maintenanceURL  = $config->maintenanceURL;

$app->boot(new FileSystem($config->envFile));

//A HEAD request is a GET whose body is not sent
if(Request::$method == "HEAD") Request::$method = "GET";

//API responses are JSON by default, a handler may send its own Content-Type
if(ErrorHandler::$json) header("Content-Type: application/json; charset=utf-8");

if($config->pagesFile !== null){
  $app->router->load($config->pagesFile, $config->displayDir);
  if(isset($systemApp->routeFiles->pages)) $app->router->load($systemApp->routeFiles->pages, $systemApp->displayDir);
}

if(!ErrorHandler::$json){
  $app->router->show();
}else{
  $apiFile = $systemApp !== null ? $systemApp->routeFiles->apiHandler ?? null : $config->apiFile;
  if($apiFile !== null) require_once($apiFile);

  //No route answered the API request
  if(!Route::$matched){
    if(Request::$method == "OPTIONS"){ //CORS preflight, headers are set by the application
      http_response_code(204);
    }else{
      ErrorHandler::respond(404, "Route not found");
    }
  }
}
?>
