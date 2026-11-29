<?php
declare(strict_types=1);
$state=json_decode(file_get_contents(__DIR__.'/../backend/storage/browser-fixture.json'),true,512,JSON_THROW_ON_ERROR);
foreach (['DB_DATABASE'=>'database','DB_HOST'=>'host','DB_USERNAME'=>'username','DB_PASSWORD'=>'password'] as $key=>$field) putenv($key.'='.$state[$field]);
require __DIR__.'/../backend/bootstrap.php';
restore_exception_handler();
$action=$argv[1]??'';
$_SESSION['user_id']=str_starts_with($action,'reserve-space-') ? 2 : 1;
try {
    if ($action==='confirm') PaymentController::confirm(1);
    elseif ($action==='reject') PaymentController::reject(1);
    elseif (str_starts_with($action,'reserve-space-')) {
        ReservationController::store([
            'space_id'=>(int)substr($action,14),
            'vehicle_id'=>900001,
            'starts_on'=>ReservationController::today(),
        ]);
    }
    else throw new RuntimeException('Acción inválida');
    echo "ACCEPTED\n";
} catch (ValidationException $e) {
    echo "CONFLICT\n";
}
