<?php
trait Data {
    // Data Methods
    private function dataLink($charset, $sqlMode){
        /**
         * A connection of its own for moving data. It takes one statement at a time, so that text in a data file cannot bring a second one,
         * and it does not depend on the sql_mode of the server
         */
        $options = [
            PDO::ATTR_ERRMODE                  => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE       => PDO::FETCH_NUM,
            PDO::ATTR_EMULATE_PREPARES         => false,
            PDO::MYSQL_ATTR_MULTI_STATEMENTS   => false,
            PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => false //row by row, a table may be larger than the memory
        ];
        if(getAppEnv("DB_SSL") === "true") $options[PDO::MYSQL_ATTR_SSL_CA] = $this->configs->miscFiles->db_certificate;
        try {
            $link = new PDO("mysql:host=".getAppEnv("DB_HOST").";dbname=".getAppEnv("DB_DATABASE").";charset={$charset}", getAppEnv("DB_USER"), getAppEnv("DB_PASSWORD"), $options);
        } catch (PDOException $problem) {
            throw new RuntimeException("Database connection failed: ".$problem->getMessage()); //a new one, the trace of the first holds the password
        }
        $link->exec("SET SESSION sql_mode = {$sqlMode}");
        return $link;
    }
    private function dataFileHead($file){
        /**
         * @return array what the comments at the top of a data file say: the table, and the character set (null in files older than 1.1.0)
         */
        $head   = ["table" => "", "charset" => null];
        $handle = fopen($file, "r");
        while(($line = fgets($handle)) !== false && (trim($line) === "" || strpos($line, "--") === 0)){
            if(preg_match("/^-- (Table Name|Character Set)\s*:(.+)/", $line, $found)) $head[$found[1] == "Table Name" ? "table" : "charset"] = trim($found[2]);
        }
        fclose($handle);
        return $head;
    }
    private function dataStatements($file, $byLine){ //$byLine: a line that ends in ); ends its statement, which only files of 1.1.0 and later promise
        $handle    = fopen($file, "r");
        $statement = "";
        while(($line = fgets($handle)) !== false){
            if($statement === "" && (trim($line) === "" || strpos($line, "--") === 0)) continue; //a comment. Further on it is part of a text
            $statement .= $line;
            if($byLine && substr(rtrim($line, "\r\n"), -2) == ");"){
                yield $statement;
                $statement = "";
            }
        }
        fclose($handle);
        if($statement !== "") yield $statement;
    }
    private function insertData($schemaName, $tableName, $file, $charset){
        try {
            //Strict, so that no value is changed to make it fit. Dates such as 0000-00-00 and the id 0 are taken as they are.
            //An older file may lean on the mode of the server, such as NULL for an empty text
            $link = $charset !== null
                ? $this->dataLink($charset, "'STRICT_ALL_TABLES,ALLOW_INVALID_DATES,NO_AUTO_VALUE_ON_ZERO'")
                : $this->dataLink(getAppEnv("DB_CHARSET"), "CONCAT(REPLACE(@@GLOBAL.sql_mode, 'NO_BACKSLASH_ESCAPES', ''), ',NO_AUTO_VALUE_ON_ZERO')");
            $link->exec("SET FOREIGN_KEY_CHECKS = 0");

            $reset = $this->resetSchema($schemaName, $tableName, true);
            if(!is_array($reset) || $reset["code"] != "r2") return ["status" => false, "message" => "The table could not be built again"];

            $inserted = 0;
            $link->beginTransaction();
            foreach($this->dataStatements($file, $charset !== null) as $statement) $inserted += $link->exec($statement);
            $link->commit();
        } catch (RuntimeException $problem) { //a PDOException is one too
            return ["status" => false, "message" => $problem->getMessage()];
        }
        return ["status" => $inserted > 0, "totalInserted" => $inserted, "message" => "The file holds no rows"];
    }
    private function backupName($tableName){ //of the file that keeps the rows of a table during an import. Never that of another table
        $name = $tableName."_before_import";
        while($this->configs->db->tableExist($name) || (is_file($this->dataFile($name)) && $this->dataFileHead($this->dataFile($name))["table"] != $tableName)) $name .= "_";
        return $name;
    }
    private function sqlValue($link, $cell, $type){
        if($cell === null) return "NULL";
        if($type == "number") return is_float($cell) ? var_export($cell, true) : (string) $cell; //a cast drops digits
        if($type == "bytes") return "X'".bin2hex($cell)."'";
        return $link->quote($cell); //also keeps a value on one line, the import reads the file by line
    }
    private function dataFile($name){
        return $this->configs->dataDir."/".$name.$this->configs->dataFileSuffix.".zld.sql";
    }
    private function exportData($tableName, $fileName = null){
        $link    = $this->dataLink("utf8mb4", "''"); //utf8mb4 holds the characters of every other set
        $columns = []; //name => number, bytes or text
        $select  = [];

        foreach($this->configs->db->run("DESCRIBE `{$tableName}`")["data"] as $column){
            if(preg_match("/(VIRTUAL|STORED|PERSISTENT) GENERATED|^(VIRTUAL|PERSISTENT)$/i", $column["Extra"])) continue; //the database fills these itself

            $name = "`".str_replace("`", "``", $column["Field"])."`";
            $kind = strtolower(preg_replace("/\W.*/s", "", $column["Type"])); //the first word, such as int of int(11) unsigned

            if(in_array($kind, ["tinyint", "smallint", "mediumint", "int", "bigint", "decimal", "float", "double", "year", "bit"])){
                $columns[$name] = "number";
            }else if(preg_match("/blob$|binary$|^(geometry|point|linestring|polygon|multi\w+|geom\w+)$/", $kind)){
                $columns[$name] = "bytes";
            }else{
                $columns[$name] = "text";
            }
            $select[] = $kind == "bit" ? "{$name} + 0" : ($kind == "float" ? "{$name} + 0E0" : $name); //MySQL shows a float with 6 digits only
        }

        $head   = "-- Zion Light SQL Dump\n";
        $head  .= "-- App Name         : {$this->configs->appName}\n";
        $head  .= "-- Generation Time  : ".date("M d, Y \a\\t h:i A")."\n"; // Jun 20, 2022 at 05:28 PM";
        $head  .= "-- Data Engine      : ".getAppEnv("DB_ENGINE")." version ".$link->getAttribute(PDO::ATTR_SERVER_VERSION)."\n";
        $head  .= "-- Database Name    : ".getAppEnv("DB_DATABASE")."\n";
        $head  .= "-- Character Set    : utf8mb4\n";
        $head  .= "-- Table Name       : {$tableName}\n\n";
        $head  .= "--\n-- Dumping data for table `{$tableName}`\n--\n\n";
        $insert = "INSERT INTO `{$tableName}` (".implode(", ", array_keys($columns)).") VALUES\n";

        $types  = array_values($columns);
        $file   = $this->dataFile($fileName ?? $tableName);
        $part   = $file.".part"; //takes the place of the file once it is whole
        $handle = null;
        $total  = 0;
        $size   = 0; //of the statement so far. A server takes only so much at once
        register_shutdown_function(fn() => is_file($part) && @unlink($part)); //left when it could not be finished

        foreach($link->query("SELECT ".implode(", ", $select)." FROM `{$tableName}`") as $row){
            if($handle === null) $handle = $this->openToWrite($part);
            $values = [];
            foreach($row as $n => $cell) $values[] = $this->sqlValue($link, $cell, $types[$n]);
            $values = "(".implode(", ", $values).")";

            if($total++ == 0) $before = $head.$insert;
            else if($size + strlen($values) > 1000000) [$before, $size] = [";\n".$insert, 0];
            else $before = ",\n";
            $this->writeAll($handle, $part, $before.$values);
            $size += strlen($values);
        }
        if($handle !== null){
            $this->writeAll($handle, $part, ";\n");
            if(!fclose($handle) || !@rename($part, $file)) $this->error(["The file ", $file, " cannot be written"]);
        }
        return ["status" => $total > 0, "total" => $total];
    }
    private function importData($dataFile){
        $head           = $this->dataFileHead($dataFile);
        $tableName      = $head["table"];
        $totalInserted  = 0;
        $status         = "c4"; //answered no
        $message        = "";
        $backup         = null;

        //check if table exist
        $tableExist = $this->configs->db->tableExist($tableName);
       
        if ($tableExist){
            //get schema name
            $schemaName = @$this->getTableSchemaName($tableName)["schema_name"];
            $answered = false;

            if (strlen($schemaName)){
                while (!$answered) { 
                    $prompt = $this->color("\n You are about to empty the table: '$tableName' and fill it with new data. Do you proceed? Y or N ", "blue", "yellow");
                    $input =  $this->readAnswer($prompt);  
                    if($input != "n" && $input != "y"){
                        echo "Please press 'Y' for yes and 'N' for no\n";
                        continue;
                    } 
    
                    if(strtolower($input) == "y"){
                        //the rows of now, in case the import fails. Not when they are what is being imported
                        $name = $this->backupName($tableName);
                        if($dataFile != $this->dataFile($name)){
                            $this->exportData($tableName, $name);
                            if(is_file($this->dataFile($name))) $backup = $name; //an empty table may have one from an import that failed before
                        }

                        $insertData = $this->insertData($schemaName, $tableName, $dataFile, $head["charset"]);
                        if($insertData["status"]){//imported
                            $totalInserted  = $insertData["totalInserted"];
                            $status = "c0";
                            if($backup !== null) unlink($this->dataFile($backup));
                        }else{//could not import data
                            $status  = "c2";
                            $message = $insertData["message"];
                        } 
                    }
    
                    $answered = true;
                }
            }else{
                $status = "c3";// Table not tracked
            }
            
        }else{
            $status = "c1";//Table does not exist
        }

        return [
            "code" => $status,
            "tableName" => $tableName,
            "totalInserted" => $totalInserted,
            "message" => $message,
            "backup" => $backup
        ];
    }
}
?>