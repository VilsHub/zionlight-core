<?php
/**
 *
 */

use vilshub\helpers\Message;
use vilshub\helpers\Style;
use vilshub\validator\Validator;


/**
  *
  */
function redirect($url){
    //Validate argument
    $msg1 = "Invalid argument value, ".Style::color("redirect(x)", "black")." function argument must be a string";
    Validator::validateString($url,  $msg1);
    header("Location: {$url}");
}

function redirectAndExit($url){
    //For a page that must not be shown: the request ends here, so its content is not sent with the redirect
    redirect($url);
    while(ob_get_level() && @ob_end_clean()); //nor what was printed before the check
    exit;
}

function httpTerminate($code, $message=null){
  //Ends the request with an error: JSON for an API request, plain text for a page
  $defaultMessages = [
    403 => "Error 403: Access denied",
    404 => "Error 404: The target resource is not found",
    415 => "Error 415: The sent resource is not supported"
  ];
  $status = (int) $code;
  if($status < 400 || $status > 599) $status = 500; //not an error status, never answer it as a success
  $message = $message ?? $defaultMessages[$status] ?? "HTTP error: something went wrong";

  if(ErrorHandler::$json){
    ErrorHandler::respond($status, $message);
    exit;
  }
  http_response_code($status);
  die($message);
}
?>
