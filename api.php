<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

function listItems(PDO $pdo): array
{
    $rows = $pdo->query('SELECT id, name, checked FROM shopping ORDER BY id')->fetchAll();

    return array_map(static function (array $row): array {
        return [
            'id' => (int) $row['id'],
            'name' => $row['name'],
            'checked' => (bool) $row['checked'],
        ];
    }, $rows);
}

// 읽기는 GET, 추가·체크·삭제는 POST만 받는다.
$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && $method !== 'POST') {
    header('Allow: GET, POST');
    respond(405, ['error' => '허용되지 않는 요청입니다.']);
}

// 입력 검사는 DB에 접속하기 전에 끝낸다.
$action = null;
$name = '';
$id = 0;
$checked = false;

if ($method === 'POST') {
    // JSON만 받는다. 다른 사이트의 입력 양식이 보낸 요청은 여기서 걸러진다.
    if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) {
        respond(415, ['error' => '요청 형식이 올바르지 않습니다.']);
    }

    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        respond(400, ['error' => '요청 형식이 올바르지 않습니다.']);
    }

    $action = $input['action'] ?? null;

    if ($action === 'add') {
        $name = $input['name'] ?? null;
        // 빈 칸, 공백, 보이지 않는 문자만 있으면 저장하지 않는다.
        if (!is_string($name) || preg_match('/^[\s\p{Z}\p{Cf}]*$/u', $name)) {
            respond(400, ['error' => '살 것을 입력해 주세요.']);
        }
        $name = preg_replace('/^[\s\p{Z}]+|[\s\p{Z}]+$/u', '', $name);
        if (!preg_match('/^.{1,100}$/su', $name)) {
            respond(400, ['error' => '100자까지 입력할 수 있습니다.']);
        }
    } elseif ($action === 'check' || $action === 'delete') {
        $id = $input['id'] ?? null;
        if (!is_int($id) || $id < 1) {
            respond(400, ['error' => '항목 번호가 올바르지 않습니다.']);
        }
        if ($action === 'check') {
            $checked = $input['checked'] ?? null;
            if (!is_bool($checked)) {
                respond(400, ['error' => '체크 값이 올바르지 않습니다.']);
            }
        }
    } else {
        respond(400, ['error' => '허용되지 않는 요청입니다.']);
    }
}

try {
    // DB 접속 정보는 서버가 넣어 주는 환경변수만 쓴다.
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        getenv('DB_HOST'),
        getenv('DB_PORT'),
        getenv('DB_NAME')
    );
    $pdo = new PDO($dsn, getenv('DB_USER'), getenv('DB_PASSWORD'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS shopping (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            checked BOOLEAN NOT NULL DEFAULT FALSE,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) DEFAULT CHARSET=utf8mb4'
    );

    if ($action === 'add') {
        $pdo->prepare('INSERT INTO shopping (name) VALUES (?)')->execute([$name]);
    } elseif ($action === 'check') {
        $pdo->prepare('UPDATE shopping SET checked = ? WHERE id = ?')->execute([(int) $checked, $id]);
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM shopping WHERE id = ?')->execute([$id]);
    }

    // 어떤 요청이든 최신 목록을 돌려준다.
    respond(200, ['items' => listItems($pdo)]);
} catch (Throwable $e) {
    // 자세한 원인은 서버 로그에만 남긴다.
    error_log($e->getMessage());
    respond(500, ['error' => '서버에서 처리하지 못했습니다.']);
}
