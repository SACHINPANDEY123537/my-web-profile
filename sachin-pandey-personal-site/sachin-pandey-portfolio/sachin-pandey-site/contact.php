<?php
/**
 * Contact form handler.
 * Validates input, verifies CSRF, stores the message in MySQL.
 * Responds with JSON for the AJAX form, or redirects for a plain POST.
 */

require_once __DIR__ . '/includes/functions.php';

if (!is_post()) {
    redirect('index.php');
}

$json = wants_json();

/** Send a response in whichever format the client expects. */
function respond(bool $ok, string $message, array $fieldErrors = []): void
{
    global $json;

    if ($json) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'     => $ok,
            'errors' => $ok ? [] : array_map(static fn($m) => ['message' => $m], $fieldErrors ?: [$message]),
        ]);
        exit;
    }

    redirect('index.php?contact=' . ($ok ? 'sent' : 'error') . '#contact');
}

// ---- CSRF -----------------------------------------------------------------
csrf_verify();

// ---- Honeypot: bots fill hidden fields, humans do not ----------------------
if (trim((string) post('_gotcha')) !== '') {
    respond(true, 'Thanks — your message has been sent.');   // silently accept
}

// ---- Throttle: max 3 messages per 10 minutes per session ------------------
$now  = time();
$sent = $_SESSION['contact_times'] ?? [];
$sent = array_values(array_filter($sent, static fn($t) => ($now - $t) < 600));

if (count($sent) >= 3) {
    respond(false, 'You have sent several messages already. Please wait a few minutes before trying again.');
}

// ---- Validate -------------------------------------------------------------
$name    = trim((string) post('name'));
$email   = trim((string) post('email'));
$subject = trim((string) post('subject'));
$message = trim((string) post('message'));

$errors = [];

if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
    $errors[] = 'Please enter your name (2–120 characters).';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
    $errors[] = 'Please enter a valid email address.';
}
if (mb_strlen($subject) > 190) {
    $errors[] = 'The subject is too long (maximum 190 characters).';
}
if (mb_strlen($message) < 5 || mb_strlen($message) > 5000) {
    $errors[] = 'Please write a message between 5 and 5000 characters.';
}

if ($errors) {
    respond(false, $errors[0], $errors);
}

// ---- Store ----------------------------------------------------------------
try {
    $stmt = db()->prepare(
        'INSERT INTO messages (name, email, subject, message, ip_address, user_agent)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $name,
        $email,
        $subject !== '' ? $subject : null,
        $message,
        client_ip(),
        mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
    ]);

    $sent[] = $now;
    $_SESSION['contact_times'] = $sent;

    respond(true, 'Thanks — your message has been sent. Sachin will reply by email.');
} catch (Throwable $e) {
    if (APP_DEBUG) {
        respond(false, 'Database error: ' . $e->getMessage());
    }
    respond(false, 'Sorry, your message could not be saved right now. Please email directly.');
}
