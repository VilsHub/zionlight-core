<?php
/**
 * Functions a project may have written itself. They are loaded after the files of the project and its packages, and not through
 * composer.json, whose list would load them first
 */
if (!function_exists("t")){
    function t($key, $values = []){ //a text of lang/, in the language in use. It does not escape HTML
        return Lang::get($key, $values);
    }
}
//Packages with symfony/var-dumper in them, such as PsySH, bring a dd() and a dump() of their own
if(!function_exists("dd")){
  function dd($mixData){
    pretty_print($mixData, true);
  }
}
if(!function_exists("dump")){
function dump($countable, &$level=1){
  $n = count($countable);

  if($n > 0){
    
    foreach ($countable as $key => $value) {
      if (is_array($value)){
        $level++;
        $tab = tab($level);
        echo '<pre>'; 
        echo $tab.$key.": [ ";
        dump($value, $level);

        echo " ]";
        echo '</pre>';
        
      }else{
        $tab = tab($level);
        echo '<pre>'; 
        echo $tab.$key.": ".$value."=$level";
        echo '</pre>';
      }
     $level--;
     $level = $level <= 0? 1: $level;
    }

   
  }

}
}
?>
