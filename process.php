<?php
$fields = [
  'firstName','lastName','email','phone','dob','gender',
  'address','city','state','zip','program','intake','about'
];

function val($key) {
  $v = isset($_POST[$key]) ? $_POST[$key] : '';
  return htmlspecialchars(trim($v), ENT_QUOTES, 'UTF-8');
}

function arr($key) {
  $v = isset($_POST[$key]) ? $_POST[$key] : [];
  if (!is_array($v)) $v = [$v];
  return array_map(function($x){ return htmlspecialchars(trim($x), ENT_QUOTES, 'UTF-8'); }, $v);
}

$missing = [];
foreach (['firstName','lastName','email','phone','dob','gender','address','city','state','zip','program','intake','agree'] as $k) {
  if (!isset($_POST[$k]) || (is_string($_POST[$k]) && trim($_POST[$k]) === '')) $missing[] = $k;
}

$skills = arr('skills');

$savedId = null;
$saveError = '';
if (empty($missing)) {
  $raw = function($k){ return isset($_POST[$k]) ? trim($_POST[$k]) : ''; };
  $rawSkills = isset($_POST['skills']) ? (is_array($_POST['skills']) ? $_POST['skills'] : [$_POST['skills']]) : [];
  $skillsCsv = implode(', ', array_map(function($x){ return trim($x); }, $rawSkills));

  $host = getenv('DB_HOST') ?: '127.0.0.1';
  $user = getenv('DB_USER') ?: 'root';
  $pass = getenv('DB_PASS') ?: '';
  $db   = getenv('DB_NAME') ?: 'registrations';

  $conn = @new mysqli($host, $user, $pass);
  if (!$conn->connect_errno) {
    $conn->query("CREATE DATABASE IF NOT EXISTS `".$db."`");
    $conn->select_db($db);
    $conn->query("CREATE TABLE IF NOT EXISTS applications (\n      id INT AUTO_INCREMENT PRIMARY KEY,\n      first_name VARCHAR(100), last_name VARCHAR(100), email VARCHAR(255), phone VARCHAR(50),\n      dob DATE, gender VARCHAR(30), address VARCHAR(255), city VARCHAR(100), state VARCHAR(100), zip VARCHAR(20),\n      program VARCHAR(100), intake VARCHAR(50), skills TEXT, about TEXT,\n      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP\n    )");
    $stmt = $conn->prepare("INSERT INTO applications (first_name,last_name,email,phone,dob,gender,address,city,state,zip,program,intake,skills,about) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
    if ($stmt) {
      $fn = $raw('firstName');
      $ln = $raw('lastName');
      $em = $raw('email');
      $ph = $raw('phone');
      $dob = $raw('dob');
      $gd = $raw('gender');
      $ad = $raw('address');
      $ct = $raw('city');
      $st = $raw('state');
      $zp = $raw('zip');
      $pg = $raw('program');
      $in = $raw('intake');
      $sk = $skillsCsv;
      $ab = $raw('about');
      $stmt->bind_param('ssssssssssssss', $fn,$ln,$em,$ph,$dob,$gd,$ad,$ct,$st,$zp,$pg,$in,$sk,$ab);
      if ($stmt->execute()) {
        $savedId = $stmt->insert_id;
      } else {
        $saveError = 'insert_failed';
      }
      $stmt->close();
    } else {
      $saveError = 'prepare_failed';
    }
    $conn->close();
  } else {
    $saveError = 'connect_failed';
  }
}

?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Application Summary</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/style.css" />
</head>
<body>
  <header class="site-header">
    <h1>Application Summary</h1>
    <p>Review the details you submitted.</p>
  </header>
  <main class="container">
    <?php if (!empty($missing)) { ?>
      <section class="card">
        <h2>Submission Error</h2>
        <p>Some required fields are missing:</p>
        <ul>
          <?php foreach ($missing as $m) { ?>
            <li class="badge"><?php echo htmlspecialchars($m, ENT_QUOTES, 'UTF-8'); ?></li>
          <?php } ?>
        </ul>
        <div class="actions">
          <a class="btn" href="index.html">Go Back</a>
        </div>
      </section>
    <?php } else { ?>
      <section class="card">
        <h2>Personal Information</h2>
        <div class="summary">
          <div class="row"><div class="label">Name</div><div class="value"><?php echo val('firstName') . ' ' . val('lastName'); ?></div></div>
          <div class="row"><div class="label">Email</div><div class="value"><?php echo val('email'); ?></div></div>
          <div class="row"><div class="label">Phone</div><div class="value"><?php echo val('phone'); ?></div></div>
          <div class="row"><div class="label">Date of Birth</div><div class="value"><?php echo val('dob'); ?></div></div>
          <div class="row"><div class="label">Gender</div><div class="value"><?php echo val('gender'); ?></div></div>
        </div>
      </section>
      <section class="card">
        <h2>Storage</h2>
        <div>
          <?php if ($savedId) { ?>
            <span class="badge">Saved in MySQL (ID #<?php echo (int)$savedId; ?>)</span>
          <?php } else { ?>
            <span class="badge">Not saved to DB<?php echo $saveError ? ' ('.$saveError.')' : ''; ?></span>
          <?php } ?>
        </div>
      </section>
      <section class="card">
        <h2>Address</h2>
        <div class="summary">
          <div class="row"><div class="label">Street</div><div class="value"><?php echo val('address'); ?></div></div>
          <div class="row"><div class="label">City</div><div class="value"><?php echo val('city'); ?></div></div>
          <div class="row"><div class="label">State</div><div class="value"><?php echo val('state'); ?></div></div>
          <div class="row"><div class="label">ZIP / PIN</div><div class="value"><?php echo val('zip'); ?></div></div>
        </div>
      </section>
      <section class="card">
        <h2>Program Details</h2>
        <div class="summary">
          <div class="row"><div class="label">Program</div><div class="value"><?php echo val('program'); ?></div></div>
          <div class="row"><div class="label">Intake</div><div class="value"><?php echo val('intake'); ?></div></div>
          <div class="row"><div class="label">Skills</div><div class="value">
            <?php if (empty($skills)) { echo 'None specified'; } else { echo implode(', ', $skills); } ?>
          </div></div>
          <div class="row"><div class="label">About</div><div class="value"><?php echo nl2br(val('about')); ?></div></div>
        </div>
      </section>
      <section class="card actions">
        <a class="btn" href="index.html">Submit Another Application</a>
      </section>
    <?php } ?>
  </main>
  <footer class="site-footer">
    <small>© 2025 Registration Portal</small>
  </footer>
</body>
</html>
