<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Kolkata');

/**
 * Trim and HTML-escape scalar form values before they can be rendered.
 */
function clean_value($value): string
{
    if (!is_string($value) && !is_numeric($value)) {
        return '';
    }

    return htmlspecialchars(trim((string) $value), ENT_QUOTES, 'UTF-8');
}

function is_one_of(string $value, array $allowed_values): bool
{
    return in_array($value, $allowed_values, true);
}

$is_post = isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST';
$data = [];
$errors = [];
$reference_id = '';
$submitted_at = '';

if ($is_post) {
    $scalar_fields = [
        'full_name', 'email', 'phone', 'dob', 'gender', 'address',
        'usn', 'college', 'branch', 'semester', 'track', 'kit_size', 'statement'
    ];

    foreach ($scalar_fields as $field) {
        $data[$field] = clean_value($_POST[$field] ?? '');
    }

    $raw_skills = $_POST['skills'] ?? [];
    $data['skills'] = [];
    if (is_array($raw_skills)) {
        foreach ($raw_skills as $skill) {
            $clean_skill = clean_value($skill);
            if ($clean_skill !== '') {
                $data['skills'][] = $clean_skill;
            }
        }
    }

    $data['agreement'] = clean_value($_POST['agreement'] ?? '');

    $required_fields = [
        'full_name' => 'Full name',
        'email' => 'Email address',
        'phone' => 'Phone number',
        'dob' => 'Date of birth',
        'gender' => 'Gender',
        'address' => 'Address',
        'usn' => 'USN / roll number',
        'college' => 'College name',
        'branch' => 'Branch / department',
        'semester' => 'Current semester',
        'track' => 'Track / domain',
        'kit_size' => 'T-shirt / kit size',
        'statement' => 'Statement of purpose'
    ];

    foreach ($required_fields as $field => $label) {
        if ($data[$field] === '') {
            $errors[] = $label . ' is required.';
        }
    }

    if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }
    if ($data['phone'] !== '' && !preg_match('/^[0-9]{10}$/', $data['phone'])) {
        $errors[] = 'Phone number must contain exactly 10 digits.';
    }
    if ($data['dob'] !== '') {
        if (!preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/', $data['dob'])) {
            $errors[] = 'Enter a valid date of birth that is not in the future.';
        } else {
            $date = DateTime::createFromFormat('Y-m-d', $data['dob']);
            if (!$date || $date->format('Y-m-d') !== $data['dob'] || $date > new DateTime('today')) {
                $errors[] = 'Enter a valid date of birth that is not in the future.';
            }
        }
    }

    $allowed_genders = ['Female', 'Male', 'Non-binary', 'Prefer not to say'];
    $allowed_branches = ['CSE', 'ISE', 'ECE', 'ME', 'Civil', 'AI &amp; ML'];
    $allowed_semesters = [
        '1st Semester', '2nd Semester', '3rd Semester', '4th Semester',
        '5th Semester', '6th Semester', '7th Semester', '8th Semester'
    ];
    $allowed_tracks = [
        'Web Development', 'Artificial Intelligence &amp; Machine Learning',
        'Data Science', 'Cybersecurity', 'Cloud Computing', 'Internet of Things'
    ];
    $allowed_sizes = ['XS', 'S', 'M', 'L', 'XL', 'XXL'];
    $allowed_skills = ['HTML/CSS', 'JavaScript', 'PHP', 'Python', 'Java', 'SQL'];

    if ($data['gender'] !== '' && !is_one_of($data['gender'], $allowed_genders)) {
        $errors[] = 'Select a valid gender option.';
    }
    if ($data['branch'] !== '' && !is_one_of($data['branch'], $allowed_branches)) {
        $errors[] = 'Select a valid branch / department.';
    }
    if ($data['semester'] !== '' && !is_one_of($data['semester'], $allowed_semesters)) {
        $errors[] = 'Select a valid semester.';
    }
    if ($data['track'] !== '' && !is_one_of($data['track'], $allowed_tracks)) {
        $errors[] = 'Select a valid track / domain.';
    }
    if ($data['kit_size'] !== '' && !is_one_of($data['kit_size'], $allowed_sizes)) {
        $errors[] = 'Select a valid kit size.';
    }
    if (count($data['skills']) === 0) {
        $errors[] = 'Select at least one technical skill.';
    } else {
        foreach ($data['skills'] as $skill) {
            if (!is_one_of($skill, $allowed_skills)) {
                $errors[] = 'One or more selected skills are invalid.';
                break;
            }
        }
    }
    if ($data['statement'] !== '') {
        $plain_statement = html_entity_decode($data['statement'], ENT_QUOTES, 'UTF-8');
        preg_match_all('/./us', $plain_statement, $statement_characters);
        if (count($statement_characters[0]) > 500) {
            $errors[] = 'The statement of purpose must not exceed 500 characters.';
        }
    }
    if ($data['agreement'] !== 'yes') {
        $errors[] = 'Please confirm the declaration before submitting.';
    }

    if (count($errors) === 0) {
        $reference_id = 'APP-' . date('Y') . '-' . str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        $submitted_at = date('d M Y, h:i A') . ' IST';
    }
}

function display_value(array $data, string $key): string
{
    return $data[$key] ?? '';
}

function display_date(string $value): string
{
    $date = DateTime::createFromFormat('Y-m-d', $value);
    return $date ? $date->format('d M Y') : $value;
}

function render_error_list(array $errors): void
{
    if (count($errors) === 0) {
        return;
    }

    echo '<div class="server-errors" role="alert"><strong>Please review your application:</strong><ul>';
    foreach ($errors as $error) {
        echo '<li>' . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . '</li>';
    }
    echo '</ul></div>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Student Tech Connect application status and summary.">
  <title><?php echo $is_post && count($errors) === 0 ? 'Application Confirmation' : 'Application Status'; ?> · TechConnect</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
</head>
<body class="summary-page">
  <div class="page-shell">
    <header class="site-header">
      <a class="brand" href="index.html" aria-label="TechConnect home">
        <span class="brand-mark" aria-hidden="true">&lt;/&gt;</span><span>TechConnect<span class="brand-period">.</span></span>
      </a>
      <div class="header-actions">
        <span class="header-label">BCSL504 · Web Technology Lab</span>
        <button class="theme-toggle" type="button" aria-label="Switch to dark mode" aria-pressed="false">
          <span class="theme-icon" aria-hidden="true">◐</span><span class="theme-label">Dark mode</span>
        </button>
      </div>
    </header>

    <main class="summary-main">
      <?php if (!$is_post): ?>
        <section class="status-card">
          <div class="status-symbol status-symbol-info" aria-hidden="true">i</div>
          <p class="eyebrow">APPLICATION PORTAL</p>
          <h1>No application to display</h1>
          <p class="status-description">This page shows your application summary after you submit the registration form.</p>
          <a class="button button-primary" href="index.html">Go to registration <span aria-hidden="true">↗</span></a>
        </section>
      <?php elseif (count($errors) > 0): ?>
        <section class="status-card validation-card">
          <div class="status-symbol status-symbol-error" aria-hidden="true">!</div>
          <p class="eyebrow">APPLICATION NOT SUBMITTED</p>
          <h1>Some details need attention</h1>
          <p class="status-description">We couldn’t complete your registration. Please return to the form and check the following:</p>
          <?php render_error_list($errors); ?>
          <a class="button button-primary" href="index.html">Return to form <span aria-hidden="true">↗</span></a>
        </section>
      <?php else: ?>
        <div class="confirmation-heading">
          <p class="eyebrow"><span class="eyebrow-dot"></span> APPLICATION RECEIVED</p>
          <h1>Your next chapter<br><span>starts here.</span></h1>
          <p class="confirmation-lead">Thanks for registering, <?php echo display_value($data, 'full_name'); ?>. We’re excited to see what you’ll create.</p>
        </div>
        <article class="confirmation-card">
          <div class="success-banner">
            <span class="success-check" aria-hidden="true">✓</span>
            <div><strong>Registration Successful</strong><span>Your application has been received.</span></div>
            <span class="success-status">CONFIRMED</span>
          </div>
          <div class="application-meta">
            <div><span>APPLICATION ID</span><strong><?php echo htmlspecialchars($reference_id, ENT_QUOTES, 'UTF-8'); ?></strong></div>
            <div><span>SUBMITTED ON</span><strong><?php echo htmlspecialchars($submitted_at, ENT_QUOTES, 'UTF-8'); ?></strong></div>
          </div>
          <div class="summary-grid">
            <section class="summary-section">
              <div class="summary-section-heading"><span>01</span><h2>Personal details</h2></div>
              <dl class="summary-list">
                <div><dt>Full name</dt><dd><?php echo display_value($data, 'full_name'); ?></dd></div>
                <div><dt>Email address</dt><dd><?php echo display_value($data, 'email'); ?></dd></div>
                <div><dt>Phone number</dt><dd><?php echo display_value($data, 'phone'); ?></dd></div>
                <div><dt>Date of birth</dt><dd><?php echo htmlspecialchars(display_date(display_value($data, 'dob')), ENT_QUOTES, 'UTF-8'); ?></dd></div>
                <div><dt>Gender</dt><dd><?php echo display_value($data, 'gender'); ?></dd></div>
                <div><dt>Address</dt><dd><?php echo nl2br(display_value($data, 'address')); ?></dd></div>
              </dl>
            </section>
            <section class="summary-section">
              <div class="summary-section-heading"><span>02</span><h2>Academic details</h2></div>
              <dl class="summary-list">
                <div><dt>USN / roll number</dt><dd><?php echo display_value($data, 'usn'); ?></dd></div>
                <div><dt>College name</dt><dd><?php echo display_value($data, 'college'); ?></dd></div>
                <div><dt>Branch / department</dt><dd><?php echo display_value($data, 'branch'); ?></dd></div>
                <div><dt>Current semester</dt><dd><?php echo display_value($data, 'semester'); ?></dd></div>
              </dl>
            </section>
            <section class="summary-section summary-section-wide">
              <div class="summary-section-heading"><span>03</span><h2>Registration preferences</h2></div>
              <dl class="summary-list">
                <div><dt>Track / domain</dt><dd><?php echo display_value($data, 'track'); ?></dd></div>
                <div><dt>T-shirt / kit size</dt><dd><?php echo display_value($data, 'kit_size'); ?></dd></div>
                <div class="summary-item-column"><dt>Technical skills</dt><dd class="skill-badges">
                  <?php foreach ($data['skills'] as $skill): ?><span class="skill-badge"><?php echo $skill; ?></span><?php endforeach; ?>
                </dd></div>
                <div class="summary-item-column"><dt>Statement of purpose</dt><dd><?php echo nl2br(display_value($data, 'statement')); ?></dd></div>
              </dl>
            </section>
          </div>
          <div class="confirmation-footer">
            <span>Keep this summary for your records.</span>
            <span>TechConnect · BCSL504</span>
          </div>
        </article>
        <div class="summary-actions no-print">
          <button class="button button-primary" type="button" onclick="window.print()">Print / Save as PDF <span aria-hidden="true">↗</span></button>
          <a class="button button-secondary" href="index.html">New registration</a>
        </div>
      <?php endif; ?>
    </main>

    <footer class="site-footer">
      <a class="brand footer-brand" href="index.html"><span class="brand-mark" aria-hidden="true">&lt;/&gt;</span><span>TechConnect<span class="brand-period">.</span></span></a>
      <p>Built for curious minds. <span>·</span> BCSL504 Web Technology Lab</p>
      <span class="footer-year">© 2026</span>
    </footer>
  </div>
  <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
  <script src="js/script.js"></script>
</body>
</html>
