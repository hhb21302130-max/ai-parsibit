<?php
/** @var int $status @var string $message */
$status = (int) ($status ?? 500);
$message = (string) ($message ?? '');
require __DIR__ . '/generic.php';
