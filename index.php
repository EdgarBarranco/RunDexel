<?php
date_default_timezone_set('America/New_York');
error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_WARNING);

function function_check($test, $out, $files)
{
  $jobid = "";
  if (!empty($_POST["jobid"])) {
    $jobid = $_POST["jobid"];
  }
  if (empty($out)) {
    echo ",";
  } else
    switch ($test) {

      case 'Pre Os / Uptime':
        if (count($out) < 2)
          echo "Error,";
        else {
          $parts = explode(',', $out[2]);
          echo trim(strtoupper($out[0])) . " | " . trim($out[1]) . " | " . trim($parts[0]) . " " . trim($parts[1], ' 0 users') . ",";
        }
        break;

      case 'Post Os / Uptime':
        if (count($out) < 2)
          echo "Error,";
        else {
          $parts = explode(',', $out[2]);
          echo trim(strtoupper($out[0])) . " | " . trim($out[1]) . " | " . trim($parts[0]) . " " . trim($parts[1], ' 0 users') . ",";
        }
        break;

      case 'ifconfig':
        if ($jobid)
          echo $jobid . ",";
        else
          echo "Recorded,";
        break;

      case 'GPFS':
        if (strpos($out[0], 'status') !== false)
          echo "No GPFS,";
        else
          echo "Running GPFS,";
        break;

      case 'History':
        if ($jobid)
          echo $jobid . ",";
        else
          echo "Recorded,";
        break;

      case 'Pre Stealth':
        if (strpos($out[0], 'not') > 0 || strpos($out[2], 'not') > 0)
          echo "Stealth Not installed,";
        else {
          $stl = "Mode: Unknown,";
          foreach ($out as $val) {
            if (preg_match("/mode wg/", $val))
              $stl = "Mode: WG,";
            else if (preg_match("/mode svc/", $val))
              $stl = "Mode: SVC,";
          }
          echo $stl;
        }
        break;

      case 'Post Stealth':
        if (strpos($out[0], 'not') > 0 || strpos($out[2], 'not') > 0)
          echo "Stealth Not installed,";
        else {
          $stl = "Mode: Unknown,";
          foreach ($out as $val) {
            if (preg_match("/mode wg/", $val))
              $stl = "Mode: WG,";
            else if (preg_match("/mode svc/", $val))
              $stl = "Mode: SVC,";
          }
          echo $stl;
        }
        break;

      case 'Splunk':
        if (strpos($out[0], 'No') > 0)
          echo "No Splunk repo,";
        else
          echo "Splunk Repo present!,";
        break;

      case 'Pre SSSD':
        if (strpos($out[0], 'stopped') || strpos($out[0], 'NonZeroResultCode') || strpos($out[0], 'unrecognized') !== false)
          echo "NO SSSD,";
        else if (count($out) > 2) {
          if (strpos($out[1], 'not') || strpos($out[2], 'disabled;') !== false)
            echo "NO SSSD,";
          else
            echo "SSSD Running,";
        } else
          echo "SSSD Running,";
        break;

      case 'Post SSSD':
        if (strpos($out[0], 'stopped') || strpos($out[0], 'NonZeroResultCode') || strpos($out[0], 'unrecognized') !== false)
          echo "NO SSSD,";
        else if (count($out) > 2) {
          if (strpos($out[1], 'not') || strpos($out[2], 'disabled;') !== false)
            echo "NO SSSD,";
          else
            echo "SSSD Running,";
        } else
          echo "SSSD Running,";
        break;

      case 'Pre Oracle':
        if (count($out) > 4)
          echo "Running Oracle,";
        else
          echo "No Oracle,";
        break;

      case 'Post Oracle':
        if (count($out) > 4)
          echo "Running Oracle,";
        else
          echo "No Oracle,";
        break;

      case 'Pre Java':
        if (count($out) > 2)
          echo "Running Java,";
        else
          echo "No Java,";
        break;

      case 'Post Java':
        if (count($out) > 2)
          echo "Running Java,";
        else
          echo "No Java,";
        break;

      case 'Pre PS':
        if ($jobid)
          echo $jobid . ",";
        else
          echo "Recorded,";
        break;

      case 'Post PS':
        if ($jobid)
          echo $jobid . ",";
        else
          echo "Recorded,";
        break;

      case ('Pre Clean'):
        if ($jobid)
          echo $jobid . ",";
        else
          echo "Done,";
        break;

      case ('Post Clean'):
        if ($jobid)
          echo $jobid;
        else
          echo "Done";
        break;

      case ('Mounts'):
        if (strpos($out[0], '0') === 0)
          echo ",Ok.";
        else
          echo ",Error! ";
        break;

      default:
        echo "ERROR!";
    }
}

function csv_creation($array, $test_name, $files)
{
  $printed = FALSE;

  for ($i = 0; $i < count($test_name); $i++) {
    echo $test_name[$i];
    if ($i != count($test_name) - 1)
      echo ",";
    else
      echo "\n";
  }

  $hostname = array_keys($array);
  $i = 0;

  foreach ($array as $check) {
    ksort($check);
    echo $hostname[$i++] . ",";
    foreach ($check as $step => $value) {
      $size = array_keys($check);
      function_check($test_name[$step], $value, $files);
    }
    $printed = FALSE;
    if ($i < count($array))
      echo "\n";
  }
}

function getStringBetween($str, $from, $to)
{
  $sub = substr($str, strpos($str, $from) + strlen($from), strlen($str));
  return substr($sub, 0, strpos($sub, $to));
}

if (isset($_POST["submit"])) {
  $test_name = ["Hostname"];
  $output = [];

  if (isset($_FILES["check"])) {
    if ($_FILES["check"]["size"] === 0);
    else if ($_FILES["check"]["error"] > 0) {
      echo "Error uploading the log file<br />";
    } else {
      array_push($test_name, "Pre Os / Uptime", "ifconfig", "GPFS", "History", "Pre Stealth", "Splunk", "Pre SSSD", "Pre Oracle", "Pre Java", "Pre PS", "Pre Clean", "Post Os / Uptime", "Post Stealth", "Post PS", "Post SSSD", "Post Oracle", "Post Java", "Post Clean", "Mounts");
      $lines = file($_FILES["check"]["tmp_name"]);
      unset($lines[count($lines) - 1]);
    }
  }

  foreach ($lines as $line) {
    $str = explode(" ", strstr($line, '@'));
    $server = substr($str[0], 1);
    $task = strtok($str[1], ']');

    if ($task == "12" || $task == "13" || $task == "14" || $task == "15" || $task == "16")
      $ignore = TRUE;
    if ($server == "10.108.19.17" || $server == "10.108.19.148" || $server == "ent2861ml5rndk")
      $ignore = TRUE;
    if (!$ignore) {
      unset($str[0]);
      unset($str[1]);
      if ($task == "17")
        $task = "12";
      if ($task == "18")
        $task = "13";
      if ($task == "19")
        $task = "14";
      if ($task == "20")
        $task = "15";
      if ($task == "21")
        $task = "16";
      if ($task == "22")
        $task = "17";
      if ($task == "23")
        $task = "18";
      if ($task == "24")
        $task = "19";

      $output[$server][$task][] = implode(" ", $str);
    }
    $ignore = FALSE;
  }

  // echo "<pre>";
  // print_r($output);
  // echo "</pre>";

  ksort($output);
  ob_start();
  csv_creation($output, $test_name, $files);
  $output = ob_get_clean();

  $temp = tmpfile();
  fwrite($temp, $output);
  fseek($temp, 0);

  $temp_location = stream_get_meta_data($temp)['uri'];
  $now = date(' m-d-Y');
  include './PHPExcel/Classes/PHPExcel.php';
  $objReader = PHPExcel_IOFactory::createReader('CSV');
  $objPHPExcel = $objReader->load($temp_location);
  $objPHPExcel->getActiveSheet()->setTitle("Patching checks" . $now);
  $objPHPExcel->setActiveSheetIndex(0);


  $objPHPExcel->getProperties()->setCreator("Edgar Barranco");

  $file_name = "patching-check_" . date('mdY-His') . ".xlsx";
  header("Content-type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet");
  header("Content-Disposition: attachment; filename=$file_name");
  header("Pragma: no-cache");
  header("Expires: 0");
  header("Last-Modified: " . gmdate('D, d M Y H:i:s') . " GMT");
  header("Cache-Control: cache, must-revalidate");
  header('Pragma: public');

  $maxR = $objPHPExcel->getActiveSheet()->getHighestRow();
  $maxC = $objPHPExcel->getActiveSheet()->getHighestColumn();
  $last_header = $maxC . "1";
  $objPHPExcel->getActiveSheet()->getStyle("A1:$last_header")->getFont()->setBold(true);
  $objPHPExcel->getActiveSheet()->getStyle("A1:$last_header")->getFont()->setSize(12);
  $objPHPExcel->getActiveSheet()->setAutoFilter("A1:$last_header");
  $objPHPExcel->getActiveSheet()->freezePane('B2');
  for ($i = 'A'; $i <= $objPHPExcel->getActiveSheet()->getHighestColumn(); $i++) {
    if ($i === 'B') {
      $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth(61);
    } else if ($files === 2 && $i === 'M') {
      $objPHPExcel->getActiveSheet()->getColumnDimension('M')->setWidth(61);
    } else
      $objPHPExcel->getActiveSheet()->getColumnDimension($i)->setAutoSize(TRUE);
  }

  $red = ["Running GPFS", "Mode: SVC", "Mode: Unknown", "Splunk Repo present!"];
  $green = ["Mode: WG", "SSSD Running", "Running Oracle", "Running Java"];

  for ($i = 'A'; $i <= $maxC; $i++) {
    for ($j = 1; $j <= $maxR; $j++) {

      $color = 0;
      $cell = $i . $j;
      $cellValue = $objPHPExcel->getActiveSheet()->getCell($cell)->getValue();
      if (in_array($cellValue, $red))
        $color = 'FF0000';
      if (in_array($cellValue, $green))
        $color = '92D050';
      if ($color)
        $objPHPExcel->getActiveSheet()->getStyle($cell)->getFill()->applyFromArray(array('type' => PHPExcel_Style_Fill::FILL_SOLID, 'startcolor' => array('rgb' => $color)));
    }
  }

  $color = 'FF0000';
  for ($i = 2; $i <= $objPHPExcel->getActiveSheet()->getHighestRow(); $i++) {
    $cell = 'A' . $i;
    $host_name = '/' . $objPHPExcel->getActiveSheet()->getCell($cell)->getValue() . '/';
    $cell = 'B' . $i;
    $cellValueB = $objPHPExcel->getActiveSheet()->getCell($cell)->getValue();
    if (!preg_match($host_name, $cellValueB))
      $objPHPExcel->getActiveSheet()->getStyle($cell)->getFill()->applyFromArray(array('type' => PHPExcel_Style_Fill::FILL_SOLID, 'startcolor' => array('rgb' => $color)));
    if ($files === 2) {
      $cell = 'M' . $i;
      $cellValueM = $objPHPExcel->getActiveSheet()->getCell($cell)->getValue();
      if (!preg_match($host_name, $cellValueM))
        $objPHPExcel->getActiveSheet()->getStyle($cell)->getFill()->applyFromArray(array('type' => PHPExcel_Style_Fill::FILL_SOLID, 'startcolor' => array('rgb' => $color)));
    }
  }

  for ($i = 2; $i <= $objPHPExcel->getActiveSheet()->getHighestRow(); $i++) {
    //Stealht
    $pre_cell = 'F' . $i;
    $post_cell = 'N' . $i;
    $pre = '/' . $objPHPExcel->getActiveSheet()->getCell($pre_cell)->getValue() . '/';
    $post = $objPHPExcel->getActiveSheet()->getCell($post_cell)->getValue();
    if (!preg_match($pre, $post))
      $objPHPExcel->getActiveSheet()->getStyle($post_cell)->getFill()->applyFromArray(array('type' => PHPExcel_Style_Fill::FILL_SOLID, 'startcolor' => array('rgb' => $color)));

    //SSSD
    $pre_cell = 'H' . $i;
    $post_cell = 'P' . $i;
    $pre = '/' . $objPHPExcel->getActiveSheet()->getCell($pre_cell)->getValue() . '/';
    $post = $objPHPExcel->getActiveSheet()->getCell($post_cell)->getValue();
    if (!preg_match($pre, $post))
      $objPHPExcel->getActiveSheet()->getStyle($post_cell)->getFill()->applyFromArray(array('type' => PHPExcel_Style_Fill::FILL_SOLID, 'startcolor' => array('rgb' => $color)));

    //Oracle
    $pre_cell = 'I' . $i;
    $post_cell = 'Q' . $i;
    $pre = '/' . $objPHPExcel->getActiveSheet()->getCell($pre_cell)->getValue() . '/';
    $post = $objPHPExcel->getActiveSheet()->getCell($post_cell)->getValue();
    if (!preg_match($pre, $post)) {
      $objPHPExcel->getActiveSheet()->getStyle($post_cell)->getFill()->applyFromArray(array('type' => PHPExcel_Style_Fill::FILL_SOLID, 'startcolor' => array('rgb' => $color)));
    }

    //Java
    $pre_cell = 'J' . $i;
    $post_cell = 'R' . $i;
    $pre = '/' . $objPHPExcel->getActiveSheet()->getCell($pre_cell)->getValue() . '/';
    $post = $objPHPExcel->getActiveSheet()->getCell($post_cell)->getValue();
    if (!preg_match($pre, $post))
      $objPHPExcel->getActiveSheet()->getStyle($post_cell)->getFill()->applyFromArray(array('type' => PHPExcel_Style_Fill::FILL_SOLID, 'startcolor' => array('rgb' => $color)));

    //Kernel
    $pre_cell = 'B' . $i;
    $post_cell = 'M' . $i;
    $pre = $objPHPExcel->getActiveSheet()->getCell($pre_cell)->getValue();
    $post = $objPHPExcel->getActiveSheet()->getCell($post_cell)->getValue();
    $pre_kernel = getStringBetween($pre, " | ", " | ");
    $post_kernel = getStringBetween($post, " | ", " | ");
    $pre_kernel = '/' . $pre_kernel . '/';
    if (preg_match($pre_kernel, $post_kernel))
      $objPHPExcel->getActiveSheet()->getStyle($post_cell)->getFill()->applyFromArray(array('type' => PHPExcel_Style_Fill::FILL_SOLID, 'startcolor' => array('rgb' => 'FFFF99')));

    //Mounts
    $post_cell = 'T' . $i;
    $post = $objPHPExcel->getActiveSheet()->getCell($post_cell)->getValue();
    if (!preg_match("/Ok./", $post))
      $objPHPExcel->getActiveSheet()->getStyle($post_cell)->getFill()->applyFromArray(array('type' => PHPExcel_Style_Fill::FILL_SOLID, 'startcolor' => array('rgb' => $color)));
  }


  $objPHPExcel->getActiveSheet()->setSelectedCell('A1');
  $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
  $objWriter->save('php://output');

  fclose($temp);
} else {
?>
  <!DOCTYPE html>
  <html>
  <!-- RunDexel Patching Checks by Edgar Barranco 11-25-2025 -->

  <head>
    <title>RunDexel - Rundeck Patching Checks</title>
    <meta http-equiv="Content-Type" content="text/html;charset=UTF-8">
    <style>
      body {
        font-family: Arial;
        font-size: 12px;
        text-align: left;
      }

      div.cent {
        font-size: 12px;
        text-align: center;
      }
    </style>
  </head>

  <body>
    <div class="cent">
      <h1>RunDexel Patching Checks</h1>
      <hr>
      <form action="<?php echo $_SERVER["PHP_SELF"]; ?>" method="post" enctype="multipart/form-data">
        Upload Rundeck logs: <input type="file" name="check"> Job id: <input type="text" name="jobid">
        <br /><br />
        <input type="submit" name="submit" />
      </form>
    </div>
  </body>

  </html><?php } ?>