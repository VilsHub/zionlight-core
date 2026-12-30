<?php
/**
 * Where the project is, and what its config/app.php leaves out
 */
function appRoot(){ //not found from __DIR__, since the package may be a link to a folder elsewhere
    static $root = null;
    return $root ??= realpath(\Composer\InstalledVersions::getRootPackage()["install_path"]);
}
function isWebProject($config){ //one with pages. Without them it is an API
    return ($config->pagesFile ?? null) !== null;
}
function prepareConfig(&$config){
    //A new version may read a key that an older config/app.php does not have. Each one gets its default here
    $misc = dirname(__DIR__, 2)."/misc";
    $root = $config->appRootDir ??= appRoot();
    $config->miscFiles = (object) ((array) ($config->miscFiles ?? []) + [
        "db_certificate"     => $misc."/certs/DigiCertGlobalRootCA.crt.pem",
        "phpini_production"  => $misc."/php-ini/production.php",
        "phpini_development" => $misc."/php-ini/development.php",
        "phpini_testing"     => $misc."/php-ini/testing.php"
    ]);
    $application = $root."/app/lib/classes/application";
    $defaults = [
        "pagesFile"         => null,
        "cacheDir"          => $root."/cache",
        "mailsDir"          => $root."/mails",
        "mailLogDir"        => $root."/logs/mail",
        "commandsDir"       => $application."/commands",
        "jobsDir"           => $application."/jobs",
        "scheduleFile"      => $root."/config/schedule.php",
        "eventsFile"        => $root."/config/events.php",
        "listenersDir"      => $application."/listeners",
        "langDir"           => $root."/lang",
        "language"          => "en",
        "commandFileSuffix" => "Command",
        "trustedProxies"    => [],
        "maintenanceMode"   => false,
        "maintenanceURL"    => "/maintenance"
    ];
    foreach ($defaults as $key => $value) $config->{$key} ??= $value;
    $config->apiFile ??= $root.(isWebProject($config) ? "/http/handlers/api.php" : "/http/api.php");
}
?>
