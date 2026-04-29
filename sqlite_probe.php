<?php
$pdo = new PDO('sqlite:' . getcwd() . '/database/database.sqlite');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('create table if not exists __tmp_probe (id integer primary key)');
echo "ok\n";
