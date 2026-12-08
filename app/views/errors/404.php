<?php
/** @var int $status @var string $message */
$status = (int) ($status ?? 404);
$message = (string) ($message ?? '');
require __DIR__ . '/generic.php';
