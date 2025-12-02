#!/usr/bin/env php
<?php
/*
 *Example of use of PrintIPP
 *
 * Copyright(C) 2008 Thomas Harding
 *
 * License: GNU AGPL v3.0 or later → https://www.gnu.org/licenses/agpl-3.0.html
 *   mailto:thomas.harding@laposte.net
 *
 */


error_reporting(E_ALL|E_STRICT);
if (!isset($argv[1]))
{
  echo "usage: ",$argv[0], ' "file"|"string"',"\n";
  exit(1);
}
$user=getenv('USER');
require_once("printipp/PrintIPP.php");
$ipp = new PrintIPP();
$ipp->setUnix();
$ipp->setPrinterUri("ipp://localhost:631/printers/Parallel_Port_1");
$ipp->setData($argv[1]);
$ipp->setUserName($user);
echo "printing job: ", $ipp->printJob(), "\n";
echo "cancelling job: ", $ipp->cancelJob($ipp->last_job), "\n";
?>
