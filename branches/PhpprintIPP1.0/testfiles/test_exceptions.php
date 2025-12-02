<?php
/*
 *Example of use of BasicIPP, with Exceptions handling
 *
 * Copyright(C) 2008 Thomas Harding
 *
 * License: GNU AGPL v3.0 or later → https://www.gnu.org/licenses/agpl-3.0.html
 *
 * mailto:thomas.harding@laposte.net
 *
 */


error_reporting(E_ALL|E_STRICT);

/*
*
* SETTINGS, YOU ARE PLEASED TO PLAY WITH THEM
*
*/
require_once('printipp/BasicIPP.php'); 

echo memory_get_usage  (false),"\n";
echo memory_get_usage  (true),"\n";

$debug = 3; // 0 to 4 (less verbose)
$host="localhost";
$printer="/printers/Parallel_Port_1";
$port=631;
$logfile="/tmp/phpprintipp";
$username="www-data";
$password=false; // set it if you need authentication to print
$handle_http_exceptions=false;
$handle_ipp_exceptions=false;
$mediatype="text/plain";
/*
END OF SETTINGS
*/


//
$ipp = new BasicIPP(); 
$ipp->with_exceptions = $handle_ipp_exceptions;
$ipp->handle_http_exceptions = $handle_http_exceptions;
$ipp->setHost($host);
  // various tests for ipv6 and SSL you can enable instead
	//$ipp->setHost("ip6-localhost");
	//$ipp->setHost("127.0.0.1");
	//$ipp->setHost("::1");
	//$ipp->ssl = 1;
	$ipp->setPort($port);
	
	//$ipp->setPort("65537"); // uncomment to generate http error


// set the value to your printer
$ipp->setPrinterURI($printer); 

//$ipp->setPrinterURI("/printers/this_one_not_exists"); // uncomment to generate error


$ipp->debug_level = $debug; // Debugging
$ipp->setLog($logfile,'file',$debug); // logging
$ipp->setUserName($username); // setting user name for server
if ($username && $password)
 $ipp->setAuthentication($username,$password);

/* printing an utf-8 file */
$ipp->setDocumentName("testfile with UTF-8 characters");
$ipp->setCharset('utf-8');
$ipp->setMimeMediaType($mediatype);
$ipp->setData("./test-utf8.txt");//Path to file.

//$ipp->setMimeMediaType('text/foobar'); // uncomment to generate error

$ipp->setAttribute('number-up',1); // pages per sheet
$ipp->setSides(1); // by default: 2 = two-sided-long-edge // other choices: 1 = one-sided // 2CE = two-sided-short-edge
try
{
  try
  {
    printf(_("Job status: %s\n"), $ipp->printJob()); // Print job, display job status 
  }
  catch (httpException $e)
  {
    printf("%s\nerrno: %s\n",$e->getMessage(),$e->getErrno());
    trigger_error("I prefer to quit", E_USER_ERROR);
  }
}
catch (ippException $e)
{
  printf("%s\nerrno: %s\n",$e->getMessage(),$e->getErrno());
  trigger_error("I prefer to quit", E_USER_ERROR);
}
?>


<?php
if ($debug)
  print $ipp->getDebug(); // display debugging output
?>

<?php
echo memory_get_usage  (false),"\n";
echo memory_get_usage  (true),"\n";

?>

END "EXCEPTIONS" TEST
<?php exit (0) ?>
