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
function pretty_print($countable, $kill=false){
  if(PHP_SAPI != "cli" && !headers_sent()) header("Content-Type: text/html; charset=utf-8"); //Kint prints HTML
  Kint::dump($countable);
  if($kill) die;
}
function pp($array, $kill=false){
  pretty_print($array, $kill);
}
function json_encode_with_csrf($array, $token){
  $array["csrf"] = $token;
  return json_encode($array);
}

function dump_if($value, $content){
  /*@value The value set by Session::set('xid', value)*/ 
  if(Session::get("xid") == $value){
    echo $content;
  }
}
function tab($n){
  $val = "";
  for ($i=0; $i < $n ; $i++) { 
    $val .= "&emsp;&emsp;";
  }

  return $val;
}
?>