<?php
use Bitrix\Main\EventManager;
$eventManager = EventManager::getInstance();

$eventManager->addEventHandler('iblock', 'OnIBlockPropertyBuildList', [
    'Project\\Iblock\\Properties\\TimesheetField',
    'GetUserTypeDescription'
]);

$eventManager->addEventHandler('main', 'OnUserTypeBuildList', [
    'Project\\Main\\Userfields\\UserSelectField',
    'GetUserTypeDescription'
]);
