<?php

declare(strict_types=1);

function send_json(int $status, $body): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function send_html(int $status, string $html): void
{
    header('Content-Type: text/html; charset=utf-8');
    http_response_code($status);
    echo $html;
    exit;
}

function start_auth_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    $secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    if (!session_start()) {
        send_json(500, ['message' => 'Could not start an authentication session.']);
    }

    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

function auth_database(): PDO
{
    static $database = null;
    if ($database instanceof PDO) {
        return $database;
    }

    if (!extension_loaded('pdo_sqlite')) {
        send_json(500, ['message' => 'SQLite support is required for account storage.']);
    }

    $directory = __DIR__ . '/../database';
    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
        send_json(500, ['message' => 'Could not create the account database directory.']);
    }

    $database = new PDO('sqlite:' . $directory . '/users.sqlite', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $database->exec('PRAGMA foreign_keys = ON');
    $database->exec(
        'CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT NOT NULL COLLATE NOCASE UNIQUE,
            password_hash TEXT NOT NULL,
            bio TEXT NOT NULL DEFAULT \'\',
            avatar_path TEXT,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )'
    );

    $columns = array_column($database->query('PRAGMA table_info(users)')->fetchAll(), 'name');
    if (!in_array('bio', $columns, true)) {
        $database->exec("ALTER TABLE users ADD COLUMN bio TEXT NOT NULL DEFAULT ''");
    }
    if (!in_array('avatar_path', $columns, true)) {
        $database->exec('ALTER TABLE users ADD COLUMN avatar_path TEXT');
    }

    return $database;
}

function authenticated_user(): ?array
{
    $userId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
    if ($userId === false || $userId === null) {
        return null;
    }

    $statement = auth_database()->prepare('SELECT id, name, email, bio, avatar_path FROM users WHERE id = :id');
    $statement->execute(['id' => $userId]);
    $user = $statement->fetch();

    if ($user === false) {
        unset($_SESSION['user_id']);
        return null;
    }

    return [
        'id' => (int) $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'bio' => $user['bio'],
        'avatarUrl' => $user['avatar_path'] === null
            ? null
            : '/api/auth/avatar?v=' . substr(hash('sha256', $user['avatar_path']), 0, 12),
    ];
}

function remove_avatar_file(?string $filename): void
{
    if ($filename === null || !preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp)\z/', $filename)) {
        return;
    }

    $path = __DIR__ . '/../storage/avatars/' . $filename;
    if (is_file($path) && !unlink($path)) {
        error_log('Could not remove a replaced customer avatar.');
    }
}

function store_avatar_upload(array $upload): string
{
    $uploadError = $upload['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
        send_json(413, ['message' => 'Choose an image smaller than 2 MB.']);
    }
    if ($uploadError !== UPLOAD_ERR_OK) {
        send_json(400, ['message' => 'The image upload did not complete. Please try again.']);
    }

    $temporaryPath = $upload['tmp_name'] ?? null;
    $size = $upload['size'] ?? 0;
    if (!is_string($temporaryPath) || !is_uploaded_file($temporaryPath)) {
        send_json(400, ['message' => 'The uploaded image is invalid.']);
    }
    if (!is_int($size) || $size < 1 || $size > 2 * 1024 * 1024) {
        send_json(413, ['message' => 'Choose an image smaller than 2 MB.']);
    }

    $image = getimagesize($temporaryPath);
    if (
        $image === false
        || $image[0] < 1
        || $image[1] < 1
        || $image[0] > 4000
        || $image[1] > 4000
        || $image[0] * $image[1] > 16000000
    ) {
        send_json(415, ['message' => 'Choose a valid image no larger than 4000 by 4000 pixels.']);
    }

    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $fileInfo->file($temporaryPath);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!is_string($mimeType) || $mimeType !== ($image['mime'] ?? null) || !isset($extensions[$mimeType])) {
        send_json(415, ['message' => 'Use a JPEG, PNG, or WebP image.']);
    }

    $directory = __DIR__ . '/../storage/avatars';
    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
        send_json(500, ['message' => 'Could not create the avatar storage directory.']);
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mimeType];
    if (!move_uploaded_file($temporaryPath, $directory . '/' . $filename)) {
        send_json(500, ['message' => 'Could not save the uploaded image.']);
    }

    return $filename;
}

function serve_current_avatar(): void
{
    start_auth_session();
    $user = authenticated_user();
    if ($user === null) {
        send_json(401, ['message' => 'Sign in to view this profile photo.']);
    }

    $statement = auth_database()->prepare('SELECT avatar_path FROM users WHERE id = :id');
    $statement->execute(['id' => $user['id']]);
    $filename = $statement->fetchColumn();
    if (!is_string($filename) || !preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp)\z/', $filename)) {
        send_json(404, ['message' => 'No profile photo is set.']);
    }

    $directory = realpath(__DIR__ . '/../storage/avatars');
    $path = $directory === false ? false : realpath($directory . DIRECTORY_SEPARATOR . $filename);
    if ($path === false || !is_file($path) || !str_starts_with($path, $directory . DIRECTORY_SEPARATOR)) {
        send_json(404, ['message' => 'Profile photo not found.']);
    }

    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $fileInfo->file($path);
    if (!in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        send_json(415, ['message' => 'Profile photo has an unsupported format.']);
    }

    header('Content-Type: ' . $mimeType);
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . filesize($path));
    readfile($path);
    exit;
}

function require_csrf_token(): void
{
    $providedToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';

    if (!is_string($providedToken) || !is_string($sessionToken) || !hash_equals($sessionToken, $providedToken)) {
        send_json(419, ['message' => 'Your session expired. Refresh the page and try again.']);
    }
}

function read_json_body(): array
{
    $body = json_decode(file_get_contents('php://input') ?: '', true);
    if (!is_array($body)) {
        send_json(400, ['message' => 'A valid JSON request body is required.']);
    }

    return $body;
}

function rotate_auth_session(?int $userId = null): string
{
    if (!session_regenerate_id(true)) {
        send_json(500, ['message' => 'Could not refresh the authentication session.']);
    }

    if ($userId === null) {
        unset($_SESSION['user_id']);
    } else {
        $_SESSION['user_id'] = $userId;
    }

    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    return $_SESSION['csrf_token'];
}

function handle_auth_route(string $path, string $method): void
{
    if ($path === '/api/auth/avatar') {
        if ($method !== 'GET') {
            send_json(405, ['message' => 'Method Not Allowed']);
        }

        serve_current_avatar();
    }

    if ($path === '/api/auth/profile') {
        start_auth_session();
        $user = authenticated_user();
        if ($user === null) {
            send_json(401, ['message' => 'Sign in to view your account.']);
        }

        if ($method === 'GET') {
            send_json(200, [
                'user' => $user,
                'orders' => [],
                'itemsPurchased' => 0,
                'purchaseHistoryAvailable' => false,
            ]);
        }
        if ($method !== 'POST') {
            send_json(405, ['message' => 'Method Not Allowed']);
        }

        require_csrf_token();
        $name = trim(is_string($_POST['name'] ?? null) ? $_POST['name'] : '');
        $bio = trim(is_string($_POST['bio'] ?? null) ? $_POST['bio'] : '');
        if ($name === '' || mb_strlen($name) > 80) {
            send_json(422, ['message' => 'Your name must be between 1 and 80 characters.']);
        }
        if (mb_strlen($bio) > 500) {
            send_json(422, ['message' => 'Your bio must be 500 characters or fewer.']);
        }

        $upload = $_FILES['avatar'] ?? null;
        if ($upload !== null && !is_array($upload)) {
            send_json(400, ['message' => 'The uploaded image is invalid.']);
        }

        $database = auth_database();
        $currentAvatarStatement = $database->prepare('SELECT avatar_path FROM users WHERE id = :id');
        $currentAvatarStatement->execute(['id' => $user['id']]);
        $oldAvatarPath = $currentAvatarStatement->fetchColumn();
        if (!is_string($oldAvatarPath)) {
            $oldAvatarPath = null;
        }

        $newAvatarPath = $oldAvatarPath;
        $uploadedAvatarPath = null;
        if (is_array($upload) && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $uploadedAvatarPath = store_avatar_upload($upload);
            $newAvatarPath = $uploadedAvatarPath;
        } elseif (($_POST['removeAvatar'] ?? '') === 'true') {
            $newAvatarPath = null;
        }

        $update = $database->prepare(
            'UPDATE users SET name = :name, bio = :bio, avatar_path = :avatar_path WHERE id = :id'
        );
        try {
            $update->execute([
                'name' => $name,
                'bio' => $bio,
                'avatar_path' => $newAvatarPath,
                'id' => $user['id'],
            ]);
        } catch (PDOException $error) {
            remove_avatar_file($uploadedAvatarPath);
            throw $error;
        }

        if ($oldAvatarPath !== $newAvatarPath) {
            remove_avatar_file($oldAvatarPath);
        }

        send_json(200, [
            'user' => authenticated_user(),
            'orders' => [],
            'itemsPurchased' => 0,
            'purchaseHistoryAvailable' => false,
        ]);
    }

    if ($path === '/api/auth/me') {
        if ($method !== 'GET') {
            send_json(405, ['message' => 'Method Not Allowed']);
        }

        start_auth_session();
        send_json(200, [
            'user' => authenticated_user(),
            'csrfToken' => $_SESSION['csrf_token'],
        ]);
    }

    if (!in_array($path, ['/api/auth/register', '/api/auth/login', '/api/auth/logout'], true)) {
        return;
    }

    if ($method !== 'POST') {
        send_json(405, ['message' => 'Method Not Allowed']);
    }

    start_auth_session();
    require_csrf_token();

    if ($path === '/api/auth/logout') {
        $csrfToken = rotate_auth_session();
        send_json(200, ['user' => null, 'csrfToken' => $csrfToken]);
    }

    $body = read_json_body();
    $email = strtolower(trim(is_string($body['email'] ?? null) ? $body['email'] : ''));
    $password = $body['password'] ?? null;

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
        send_json(422, ['message' => 'Enter a valid email address.']);
    }

    if (!is_string($password)) {
        send_json(422, ['message' => 'Enter your password.']);
    }

    $database = auth_database();

    if ($path === '/api/auth/register') {
        $name = trim(is_string($body['name'] ?? null) ? $body['name'] : '');
        if ($name === '' || mb_strlen($name) > 80) {
            send_json(422, ['message' => 'Your name must be between 1 and 80 characters.']);
        }

        if (mb_strlen($password) < 8 || strlen($password) > 72) {
            send_json(422, ['message' => 'Choose a password with at least 8 characters and no more than 72 bytes.']);
        }

        $statement = $database->prepare(
            'INSERT INTO users (name, email, password_hash) VALUES (:name, :email, :password_hash)'
        );

        try {
            $statement->execute([
                'name' => $name,
                'email' => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);
        } catch (PDOException $error) {
            if (($error->errorInfo[0] ?? null) === '23000') {
                send_json(409, ['message' => 'An account with this email already exists.']);
            }

            throw $error;
        }

        $userId = (int) $database->lastInsertId();
        $csrfToken = rotate_auth_session($userId);
        send_json(201, ['user' => authenticated_user(), 'csrfToken' => $csrfToken]);
    }

    if (strlen($password) > 72) {
        send_json(401, ['message' => 'Email or password is incorrect.']);
    }

    $statement = $database->prepare('SELECT id, password_hash FROM users WHERE email = :email');
    $statement->execute(['email' => $email]);
    $user = $statement->fetch();

    if ($user === false || !password_verify($password, $user['password_hash'])) {
        send_json(401, ['message' => 'Email or password is incorrect.']);
    }

    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        $update = $database->prepare('UPDATE users SET password_hash = :password_hash WHERE id = :id');
        $update->execute([
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'id' => $user['id'],
        ]);
    }

    $csrfToken = rotate_auth_session((int) $user['id']);
    send_json(200, ['user' => authenticated_user(), 'csrfToken' => $csrfToken]);
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';

if ($path !== '/api' && !str_starts_with($path, '/api/')) {
    if ($method !== 'GET') {
        send_json(405, ['message' => 'Method Not Allowed']);
    }

    $assetPath = rawurldecode($path);

    if (str_starts_with($assetPath, '/spa/')) {
        $spaRoot = realpath(__DIR__ . '/spa');
        $spaAsset = $spaRoot === false
            ? false
            : realpath($spaRoot . DIRECTORY_SEPARATOR . substr($assetPath, strlen('/spa/')));

        if ($spaAsset !== false && is_file($spaAsset) && str_starts_with($spaAsset, $spaRoot . DIRECTORY_SEPARATOR)) {
            $contentType = mime_content_type($spaAsset);
            header('Content-Type: ' . ($contentType === false ? 'application/octet-stream' : $contentType));
            readfile($spaAsset);
            exit;
        }

        send_json(404, ['message' => 'Not Found']);
    }

    $frontendRoot = realpath(__DIR__ . '/../../frontend/dist');
    if ($frontendRoot === false) {
        $html = file_get_contents(__DIR__ . '/spa.html');
        if ($html === false) {
            send_html(500, 'Missing spa.html');
        }
        send_html(200, $html);
    }

    $frontendAsset = realpath($frontendRoot . DIRECTORY_SEPARATOR . ltrim($assetPath, '/\\'));
    if (
        $frontendAsset !== false
        && is_file($frontendAsset)
        && str_starts_with($frontendAsset, $frontendRoot . DIRECTORY_SEPARATOR)
    ) {
        return false;
    }

    $html = file_get_contents($frontendRoot . DIRECTORY_SEPARATOR . 'index.html');
    if ($html === false) {
        send_html(503, 'Frontend build is missing. Run npm run dev to build and start the app.');
    }
    send_html(200, $html);
}

handle_auth_route($path, $method);

// Basic demo dataset (no database required).
$products = [
    [
        'id' => 1,
        'name' => 'SoundWave Pro X',
        'brand' => 'SoundWave',
        'category' => 'Over-Ear',
        'price' => 149.99,
        'description' => 'Comfortable over-ear headphones with punchy bass and balanced mids.',
        'image' => '/spa/images/over-ear.svg',
        'features' => ['Noise Isolation', '40h Battery', 'Fast Charging'],
        'stock' => 12,
    ],
    [
        'id' => 2,
        'name' => 'Studio Monitor 50',
        'brand' => 'Auralab',
        'category' => 'Studio',
        'price' => 219.00,
        'description' => 'Neutral studio monitoring with wide soundstage and accurate detail.',
        'image' => '/spa/images/studio.svg',
        'features' => ['Flat Response', 'Detachable Cable', 'Comfort Pads'],
        'stock' => 7,
    ],
    [
        'id' => 3,
        'name' => 'Swift Buds Air',
        'brand' => 'Swift',
        'category' => 'Earbuds',
        'price' => 89.50,
        'description' => 'Lightweight true wireless earbuds with clear vocals and deep bass.',
        'image' => '/spa/images/earbuds.svg',
        'features' => ['Bluetooth 5.3', 'Charging Case', 'Touch Controls'],
        'stock' => 20,
    ],
    [
        'id' => 4,
        'name' => 'GamePulse 7.1',
        'brand' => 'GamePulse',
        'category' => 'Gaming',
        'price' => 129.00,
        'description' => 'Gaming headset with spatial audio and a noise-cancelling mic.',
        'image' => '/spa/images/gaming.svg',
        'features' => ['Surround Sound', 'Noise-cancelling Mic', 'RGB Lighting'],
        'stock' => 9,
    ],
];

if ($method !== 'GET') {
    send_json(405, ['message' => 'Method Not Allowed']);
}

if ($path === '/api/products') {
    send_json(200, [
        'data' => $products,
    ]);
}

if (preg_match('#^/api/products/(\d+)$#', $path, $m)) {
    $id = (int) $m[1];
    foreach ($products as $p) {
        if ((int) $p['id'] === $id) {
            send_json(200, $p);
        }
    }
    send_json(404, ['message' => 'Not Found']);
}

send_json(404, ['message' => 'Not Found']);
