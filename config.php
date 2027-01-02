<?php
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    $httpsRequest = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== ''
        && strtolower((string)$_SERVER['HTTPS']) !== 'off';
    $sessionCookie = session_get_cookie_params();
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $sessionCookie['path'] ?: '/',
        'domain' => $sessionCookie['domain'],
        'secure' => $httpsRequest,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}
const DB_HOST = 'localhost';
const DB_USER = 'root';
const DB_PASS = '';
const DB_NAME = 'rpta_portal';
const BASE_URL = '/rpta_portal';
const APP_NAME_EN = 'Southern Provincial Road Passenger Transport Authority';
const APP_NAME_SI = 'දකුණු පළාත් මාර්ගස්ථ මගී ප්‍රවාහන අධිකාරිය';
const CONTACT_PHONE = '0912234237';
const BUS_PHOTO_URL = 'https://upload.wikimedia.org/wikipedia/commons/2/20/LANKA_ASHOK_LEYLAND_PUBLIC_BUS_AT_GALLE_RAILWAY_STATION_SRI_LANKA_JAN_2013_%288553472957%29.jpg';
const OFFICIAL_LOGO_URL = 'https://www.sprpta.lk/sms/images/sprpta_logo.png';
const OFFICIAL_LOGO_FALLBACK_URL = '/rpta_portal/assets/images/sprpta_official_logo.png';

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_errno) {
    $bootstrap = @new mysqli(DB_HOST, DB_USER, DB_PASS);
    if (!$bootstrap->connect_errno) {
        $bootstrap->query("CREATE DATABASE IF NOT EXISTS `".DB_NAME."` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $bootstrap->close();
        $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    }
}
if (!$conn || $conn->connect_errno) {
    die('<div style="font-family:Arial;padding:30px;background:#fff8f8;color:#7b1530"><h2>Database connection problem</h2><p>Please start MySQL in XAMPP and refresh.</p></div>');
}
$conn->set_charset('utf8mb4');
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function redirect($p){ header('Location: '.BASE_URL.'/'.ltrim($p,'/')); exit; }
function logged_in(){
    if(empty($_SESSION['user'])||!is_array($_SESSION['user'])) return false;
    static $checkedUserId=null;
    static $accountActive=false;
    $userId=(int)($_SESSION['user']['id']??0);
    if($userId<1){
        unset($_SESSION['user']);
        return false;
    }
    if($checkedUserId===$userId) return $accountActive;
    $checkedUserId=$userId;
    global $conn;
    $statement=$conn->prepare('SELECT is_active FROM users WHERE id=? LIMIT 1');
    if(!$statement){
        error_log('Could not prepare account status check: '.$conn->error);
        unset($_SESSION['user']);
        return false;
    }
    if(!$statement->bind_param('i',$userId)||!$statement->execute()){
        error_log('Could not check account status: '.$statement->error);
        unset($_SESSION['user']);
        return false;
    }
    $user=$statement->get_result()->fetch_assoc();
    $accountActive=is_array($user)&&(int)$user['is_active']===1;
    if(!$accountActive) unset($_SESSION['user']);
    return $accountActive;
}
function role(){ return logged_in()?($_SESSION['user']['role']??null):null; }
function require_login(){ if(!logged_in()) redirect('login.php'); }
function is_staff(){ return in_array(role(), ['admin','control_admin','driving_admin','accounts_admin','super_admin','data_entry'], true); }
function can_manage_accounts(){ return in_array(role(), ['admin','super_admin','data_entry'], true); }
function can_register_officers(){ return in_array(role(), ['admin','super_admin'], true); }
function can_manage_home_services(){ return in_array(role(), ['admin','data_entry','super_admin'], true); }
function can($r){ return role()==='super_admin' || role()===$r; }
function staff_department(){
    return ['control_admin'=>'control','driving_admin'=>'driving','accounts_admin'=>'accounts'][role()] ?? null;
}
function department_label($department){
    return ['control'=>'Admin','accounts'=>'Finance','driving'=>'Operation','other'=>'Other'][$department] ?? (string)$department;
}
function department_tasks(){
    return [
        'control'=>[
            ['Employee management','සේවක කළමනාකරණය'],
            ['Bus management','බස් රථ කළමනාකරණය'],
            ['Route management','මාර්ග කළමනාකරණය'],
            ['License management','බලපත්‍ර කළමනාකරණය'],
            ['Complaint management','පැමිණිලි කළමනාකරණය'],
            ['User management','පරිශීලක කළමනාකරණය'],
            ['Reports and information','වාර්තා සහ තොරතුරු']
        ],
        'driving'=>[
            ['Bus routes','බස් මාර්ග'],
            ['Bus timetables','බස් කාලසටහන්'],
            ['Bus stops','බස් නැවතුම්'],
            ['Runs Times','ධාවන වේලාවන්'],
            ['Bus services','බස් සේවා'],
            ['Route changes','මාර්ග වෙනස්කම්'],
            ['Running problems','ධාවන ගැටලු']
        ],
        'accounts'=>[
            ['Fee','ගාස්තු'],
            ['Payments','ගෙවීම්'],
            ['License fees','බලපත්‍ර ගාස්තු'],
            ['Fines','දඩ මුදල්'],
            ['Revenue','ආදායම්'],
            ['Payment receipts','ගෙවීම් ලදුපත්']
        ],
        'other'=>[
            ['Accessing Google Maps','Google Maps වෙත පිවිසීම'],
            ['General information request','සාමාන්‍ය තොරතුරු ඉල්ලීම'],
            ['Document and form inquiry','ලේඛන සහ පෝරම පිළිබඳ විමසීම'],
            ['Other organization service','ආයතනයේ වෙනත් සේවාවක්']
        ]
    ];
}
if (isset($_GET['lang']) && is_string($_GET['lang']) && in_array($_GET['lang'], ['si', 'en', 'ta'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
}
function lang(){
    $language = $_SESSION['lang'] ?? 'si';
    return in_array($language, ['si', 'en', 'ta'], true) ? $language : 'si';
}
function home_document_records($language = null){
    global $conn;
    $language = is_string($language) && in_array($language, ['en', 'si', 'ta'], true) ? $language : lang();
    $labelColumn = 'label_'.$language;
    $result = $conn->query("SELECT hd.id,hd.`$labelColumn` AS label,
        CASE WHEN details.home_document_id IS NOT NULL THEN (
            SELECT files.file_path FROM home_service_files files
            WHERE files.home_document_id=hd.id AND files.active=1
            ORDER BY files.sort_order,files.id LIMIT 1
        ) ELSE hd.file_path END AS file_path,
        hd.seed_key,IF(details.home_document_id IS NULL,0,1) AS has_details
        FROM home_documents hd
        LEFT JOIN home_service_details details ON details.home_document_id=hd.id
        WHERE hd.active=1 ORDER BY hd.sort_order,hd.id");
    if (!$result) {
        error_log('Could not load home page documents: '.$conn->error);
        return false;
    }
    return $result->fetch_all(MYSQLI_ASSOC);
}
function home_document_service_key(array $document){
    $serviceKeys=[
        'home_guide_01'=>'bus-transfer',
        'home_guide_02'=>'exercising-entitlements',
        'home_guide_03'=>'conductor-licenses',
        'home_guide_04'=>'conductor-training',
        'home_guide_06'=>'omni-letters',
        'home_guide_07'=>'bus-stop-facilities',
        'home_guide_08'=>'license-extension',
        'home_guide_09'=>'issue-new-permits',
        'home_guide_10'=>'permit-transfer'
    ];
    return $serviceKeys[$document['seed_key']??'']??null;
}
function home_document_url(array $document){
    if(!empty($document['has_details'])&&(int)($document['id']??0)>0){
        return BASE_URL.'/service-details.php?service_id='.(int)$document['id'];
    }
    $serviceKey=home_document_service_key($document);
    if($serviceKey!==null) return BASE_URL.'/service-details.php?service='.rawurlencode($serviceKey);
    $filePath=$document['file_path']??'';
    return is_string($filePath)&&$filePath!==''?BASE_URL.'/'.$filePath:'';
}
function home_document_has_service_detail(array $document){
    return !empty($document['has_details'])||home_document_service_key($document)!==null;
}
function lang_url($language){
    $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    if (!is_string($requestPath) || $requestPath === '') {
        $requestPath = $_SERVER['SCRIPT_NAME'] ?? '/';
    }
    $query = [];
    parse_str($_SERVER['QUERY_STRING'] ?? '', $query);
    $query['lang'] = $language;
    return $requestPath.'?'.http_build_query($query);
}

$tables = [
"CREATE TABLE IF NOT EXISTS users(id INT AUTO_INCREMENT PRIMARY KEY,full_name VARCHAR(120) NOT NULL,username VARCHAR(80) UNIQUE NOT NULL,password_hash VARCHAR(255) NOT NULL,role ENUM('passenger','data_entry','admin','control_admin','driving_admin','accounts_admin','super_admin') NOT NULL DEFAULT 'passenger',is_active TINYINT(1) NOT NULL DEFAULT 1,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB",
"CREATE TABLE IF NOT EXISTS passenger_profiles(id INT AUTO_INCREMENT PRIMARY KEY,user_id INT UNIQUE NOT NULL,nic VARCHAR(30) NOT NULL,phone VARCHAR(30) NOT NULL,email VARCHAR(120) NULL,address VARCHAR(255) NULL,district VARCHAR(80) NULL,customer_type VARCHAR(80) NULL,department VARCHAR(40) NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB",
"CREATE TABLE IF NOT EXISTS active_permits(id INT AUTO_INCREMENT PRIMARY KEY,permit_number VARCHAR(40) NULL,registration_number VARCHAR(40) NULL,permit_status VARCHAR(40) NULL,owner_name VARCHAR(150) NULL,owner_nic VARCHAR(30) NULL,owner_phone VARCHAR(30) NULL,driver_name VARCHAR(150) NULL,driver_phone VARCHAR(30) NULL,conductor_name VARCHAR(150) NULL,conductor_phone VARCHAR(30) NULL,KEY idx_active_permits_permit(permit_number),KEY idx_active_permits_registration(registration_number)) ENGINE=InnoDB",
"CREATE TABLE IF NOT EXISTS officer_profiles(id INT AUTO_INCREMENT PRIMARY KEY,user_id INT UNIQUE NOT NULL,nic VARCHAR(30) NOT NULL,phone VARCHAR(30) NOT NULL,email VARCHAR(120) NULL,position VARCHAR(120) NOT NULL,department ENUM('control','accounts','driving') NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB",
"CREATE TABLE IF NOT EXISTS services(id INT AUTO_INCREMENT PRIMARY KEY,name_en VARCHAR(180) NOT NULL,name_si VARCHAR(180) NOT NULL,category VARCHAR(80) NOT NULL,active TINYINT(1) DEFAULT 1) ENGINE=InnoDB",
"CREATE TABLE IF NOT EXISTS vehicles(id INT AUTO_INCREMENT PRIMARY KEY,vehicle_type VARCHAR(80) NOT NULL,registration_no VARCHAR(40) NOT NULL,operator_name VARCHAR(150) NULL,route VARCHAR(160) NULL,status VARCHAR(40) DEFAULT 'Active',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB",
"CREATE TABLE IF NOT EXISTS bus_stands(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(160) NOT NULL,district VARCHAR(80) NOT NULL,address VARCHAR(255) NULL,status VARCHAR(40) DEFAULT 'Active',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB",
"CREATE TABLE IF NOT EXISTS chat_sessions(id INT AUTO_INCREMENT PRIMARY KEY,session_key VARCHAR(100) NOT NULL,user_id INT NULL,started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,ended_at DATETIME NULL) ENGINE=InnoDB",
"CREATE TABLE IF NOT EXISTS chat_messages(id INT AUTO_INCREMENT PRIMARY KEY,chat_session_id INT NOT NULL,sender ENUM('user','bot') NOT NULL,message TEXT NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB",
"CREATE TABLE IF NOT EXISTS contact_messages(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(120) NOT NULL,email VARCHAR(254) NOT NULL,message TEXT NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,KEY idx_contact_messages_created(created_at)) ENGINE=InnoDB",
"CREATE TABLE IF NOT EXISTS feedback(id INT AUTO_INCREMENT PRIMARY KEY,chat_session_id INT NULL,user_id INT NULL,token_id INT NULL,rating TINYINT NOT NULL,note VARCHAR(500) NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB",
"CREATE TABLE IF NOT EXISTS client_notifications(id INT AUTO_INCREMENT PRIMARY KEY,user_id INT NOT NULL,token_id INT NOT NULL,message VARCHAR(255) NULL,is_read TINYINT(1) NOT NULL DEFAULT 0,notification_type VARCHAR(40) NOT NULL DEFAULT 'task_completed',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,UNIQUE KEY uq_client_notifications_token_type(token_id,notification_type),KEY idx_client_notifications_user_created(user_id,created_at)) ENGINE=InnoDB",
"CREATE TABLE IF NOT EXISTS complaints(id INT AUTO_INCREMENT PRIMARY KEY,user_id INT NULL,category VARCHAR(80) NOT NULL,bus_number VARCHAR(40) NULL,route VARCHAR(160) NULL,service_date DATE NULL,service_time TIME NULL,location VARCHAR(200) NULL,contact_phone VARCHAR(30) NOT NULL,contact_email VARCHAR(120) NULL,description TEXT NOT NULL,response TEXT NULL,responded_at DATETIME NULL,response_seen_at DATETIME NULL,status ENUM('received','reviewing','resolved') NOT NULL DEFAULT 'received',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,KEY idx_complaints_user_responded(user_id,responded_at)) ENGINE=InnoDB",
"CREATE TABLE IF NOT EXISTS tokens(id INT AUTO_INCREMENT PRIMARY KEY,token_no VARCHAR(40) UNIQUE NOT NULL,user_id INT NULL,full_name VARCHAR(120) NOT NULL,nic VARCHAR(30) NOT NULL,phone VARCHAR(30) NOT NULL,email VARCHAR(120) NULL,address VARCHAR(255) NULL,district VARCHAR(80) NULL,bus_number VARCHAR(40) NULL,route VARCHAR(160) NULL,vehicle_type VARCHAR(80) NULL,vehicle_no VARCHAR(40) NULL,bus_stand VARCHAR(160) NULL,service_type VARCHAR(160) NOT NULL,department VARCHAR(40) NULL,preferred_date DATE NOT NULL,preferred_time VARCHAR(20) NOT NULL,purpose VARCHAR(255) NULL,additional_details TEXT NULL,status ENUM('pending','issued','completed','cancelled') DEFAULT 'pending',status_comment TEXT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB",
"CREATE TABLE IF NOT EXISTS documents(id INT AUTO_INCREMENT PRIMARY KEY,title_en VARCHAR(200) NOT NULL,title_si VARCHAR(200) NOT NULL,file_name VARCHAR(255) NOT NULL,file_path VARCHAR(255) NOT NULL,active TINYINT(1) DEFAULT 1,seed_key VARCHAR(60) NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,UNIQUE KEY uq_documents_seed_key(seed_key)) ENGINE=InnoDB",
"CREATE TABLE IF NOT EXISTS home_documents(id INT AUTO_INCREMENT PRIMARY KEY,label_en VARCHAR(200) NOT NULL,label_si VARCHAR(200) NOT NULL,label_ta VARCHAR(200) NOT NULL,file_name VARCHAR(255) NULL,file_path VARCHAR(255) NULL,active TINYINT(1) NOT NULL DEFAULT 1,allow_pdf_add TINYINT(1) NOT NULL DEFAULT 1,sort_order INT NOT NULL DEFAULT 0,seed_key VARCHAR(60) NULL UNIQUE,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB",
"CREATE TABLE IF NOT EXISTS events(id INT AUTO_INCREMENT PRIMARY KEY,title VARCHAR(180) NOT NULL,description TEXT NULL,event_date DATE NULL,image_path VARCHAR(255) NOT NULL,active TINYINT(1) NOT NULL DEFAULT 1,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB",
"CREATE TABLE IF NOT EXISTS faqs(id INT AUTO_INCREMENT PRIMARY KEY,intent VARCHAR(100) NOT NULL,question TEXT NOT NULL,answer TEXT NOT NULL,language ENUM('en','si') NOT NULL,active TINYINT(1) DEFAULT 1,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB"
];
foreach($tables as $sql) $conn->query($sql);
$homeDocumentPdfAddColumn=$conn->query("SHOW COLUMNS FROM home_documents LIKE 'allow_pdf_add'");
if(!$homeDocumentPdfAddColumn){
    error_log('Could not inspect home document PDF settings: '.$conn->error);
    http_response_code(503);
    die('Home service settings are temporarily unavailable.');
}elseif($homeDocumentPdfAddColumn->num_rows===0&&!$conn->query('ALTER TABLE home_documents ADD COLUMN allow_pdf_add TINYINT(1) NOT NULL DEFAULT 1 AFTER active')){
    error_log('Could not add home document PDF settings: '.$conn->error);
    http_response_code(503);
    die('Home service settings are temporarily unavailable.');
}
$homeServiceSchemas=[
    "CREATE TABLE IF NOT EXISTS home_service_details(
        home_document_id INT PRIMARY KEY,
        heading_en VARCHAR(255) NOT NULL DEFAULT '',
        heading_si VARCHAR(255) NOT NULL DEFAULT '',
        heading_ta VARCHAR(255) NOT NULL DEFAULT '',
        content_en LONGTEXT NULL,
        content_si LONGTEXT NULL,
        content_ta LONGTEXT NULL,
        note_en TEXT NULL,
        note_si TEXT NULL,
        note_ta TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT fk_home_service_details_document FOREIGN KEY(home_document_id) REFERENCES home_documents(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    "CREATE TABLE IF NOT EXISTS home_service_files(
        id INT AUTO_INCREMENT PRIMARY KEY,
        home_document_id INT NOT NULL,
        title_en VARCHAR(200) NOT NULL,
        title_si VARCHAR(200) NOT NULL,
        title_ta VARCHAR(200) NOT NULL,
        file_name VARCHAR(255) NOT NULL,
        file_path VARCHAR(255) NOT NULL,
        sort_order INT NOT NULL DEFAULT 0,
        active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY idx_home_service_files_document(home_document_id,active,sort_order),
        UNIQUE KEY uq_home_service_document_path(home_document_id,file_path(191)),
        CONSTRAINT fk_home_service_files_document FOREIGN KEY(home_document_id) REFERENCES home_documents(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
];
foreach($homeServiceSchemas as $homeServiceSchema){
    if(!$conn->query($homeServiceSchema)){
        error_log('Could not create home service content schema: '.$conn->error);
        http_response_code(503);
        die('Home service content is temporarily unavailable.');
    }
}
$homeServiceFilePathIndex=$conn->query("SHOW INDEX FROM home_service_files WHERE Key_name='uq_home_service_document_path'");
if(!$homeServiceFilePathIndex){
    error_log('Could not inspect home service PDF index: '.$conn->error);
    http_response_code(503);
    die('Home service downloads are temporarily unavailable.');
}elseif($homeServiceFilePathIndex->num_rows===0){
    if(!$conn->query('DELETE older FROM home_service_files older JOIN home_service_files newer ON older.home_document_id=newer.home_document_id AND older.file_path=newer.file_path AND older.id>newer.id')){
        error_log('Could not consolidate duplicate seeded home service PDFs: '.$conn->error);
        http_response_code(503);
        die('Home service downloads are temporarily unavailable.');
    }
    if(!$conn->query('ALTER TABLE home_service_files ADD UNIQUE KEY uq_home_service_document_path(home_document_id,file_path(191))')){
        error_log('Could not add home service PDF uniqueness index: '.$conn->error);
        http_response_code(503);
        die('Home service downloads are temporarily unavailable.');
    }
}

$faqSeedError=null;
$faqRows=$conn->query('SELECT id FROM faqs LIMIT 1');
if(!$faqRows){
    $faqSeedError='Could not inspect FAQ knowledge base: '.$conn->error;
} elseif($faqRows->num_rows===0){
    $faqSeedLock=$conn->query("SELECT GET_LOCK('rpta_portal_faq_seed', 10) AS acquired");
    $faqSeedLockRow=$faqSeedLock?$faqSeedLock->fetch_assoc():null;
    if(!$faqSeedLockRow||(int)$faqSeedLockRow['acquired']!==1){
        $faqSeedError='Could not acquire FAQ seed lock: '.$conn->error;
    } else {
        $faqRows=$conn->query('SELECT id FROM faqs LIMIT 1');
        if(!$faqRows){
            $faqSeedError='Could not recheck FAQ knowledge base: '.$conn->error;
        } elseif($faqRows->num_rows===0){
            $faqSeedPath=__DIR__.'/sql/faqs_400.sql';
            $faqSeedSql=is_readable($faqSeedPath)?file_get_contents($faqSeedPath):false;
            if($faqSeedSql===false){
                $faqSeedError='Could not read FAQ seed file: '.$faqSeedPath;
            } elseif(!$conn->begin_transaction()){
                $faqSeedError='Could not begin FAQ seed transaction: '.$conn->error;
            } else {
                $faqSeeded=$conn->multi_query($faqSeedSql);
                if($faqSeeded){
                    do {
                        $faqResult=$conn->store_result();
                        if($faqResult)$faqResult->free();
                        if(!$conn->more_results())break;
                        if(!$conn->next_result()){$faqSeeded=false;break;}
                    } while(true);
                }
                if(!$faqSeeded||$conn->errno){
                    $faqSeedError='Could not import FAQ seed file: '.$conn->error;
                    $conn->rollback();
                } elseif(!$conn->commit()){
                    $faqSeedError='Could not commit FAQ seed data: '.$conn->error;
                    $conn->rollback();
                }
            }
        }
        $conn->query("SELECT RELEASE_LOCK('rpta_portal_faq_seed')");
    }
}
if($faqSeedError!==null){
    error_log($faqSeedError);
    http_response_code(503);
    die('FAQ knowledge base is temporarily unavailable.');
}

$userIsActiveColumn=$conn->query("SHOW COLUMNS FROM users LIKE 'is_active'");
if(!$userIsActiveColumn){
    error_log('Could not inspect users account status schema: '.$conn->error);
    http_response_code(503);
    die('Account status is temporarily unavailable.');
} elseif($userIsActiveColumn->num_rows===0 && !$conn->query('ALTER TABLE users ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1')){
    error_log('Could not add users.is_active: '.$conn->error);
    http_response_code(503);
    die('Account status is temporarily unavailable.');
}

$complaintResponseColumns=[
    'response'=>'TEXT NULL',
    'responded_at'=>'DATETIME NULL',
    'response_seen_at'=>'DATETIME NULL'
];
foreach($complaintResponseColumns as $column=>$definition){
    $columnResult=$conn->query("SHOW COLUMNS FROM complaints LIKE '$column'");
    if(!$columnResult){
        error_log('Could not inspect complaints.'.$column.' schema: '.$conn->error);
        http_response_code(503);
        die('Complaint responses are temporarily unavailable.');
    }
    $columnWasMissing=$columnResult->num_rows===0;
    if($columnWasMissing && !$conn->query("ALTER TABLE complaints ADD COLUMN `$column` $definition")){
        error_log('Could not add complaints.'.$column.': '.$conn->error);
        http_response_code(503);
        die('Complaint responses are temporarily unavailable.');
    }
    if($column==='response_seen_at' && $columnWasMissing && !$conn->query("UPDATE complaints SET response_seen_at=responded_at WHERE response_seen_at IS NULL AND response IS NOT NULL AND response<>'' AND responded_at IS NOT NULL")){
        error_log('Could not initialize existing complaint response visibility: '.$conn->error);
        http_response_code(503);
        die('Complaint responses are temporarily unavailable.');
    }
}
$complaintResponseIndex=$conn->query("SHOW INDEX FROM complaints WHERE Key_name='idx_complaints_user_responded'");
if(!$complaintResponseIndex){
    error_log('Could not inspect complaints response index: '.$conn->error);
} elseif($complaintResponseIndex->num_rows===0 && !$conn->query('CREATE INDEX idx_complaints_user_responded ON complaints(user_id,responded_at)')){
    error_log('Could not create complaints response index: '.$conn->error);
}

$adminRecoverySchema = "CREATE TABLE IF NOT EXISTS admin_account_recovery (
    user_id INT NOT NULL,
    recovery_email VARCHAR(254) NULL,
    failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    locked_until DATETIME NULL,
    email_requests TINYINT UNSIGNED NOT NULL DEFAULT 0,
    email_window_started_at DATETIME NULL,
    otp_hash VARCHAR(255) NULL,
    otp_expires_at DATETIME NULL,
    otp_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    otp_sent_at DATETIME NULL,
    reset_token_hash CHAR(64) NULL,
    reset_token_expires_at DATETIME NULL,
    PRIMARY KEY (user_id),
    KEY idx_admin_account_recovery_locked_until (locked_until),
    CONSTRAINT fk_admin_account_recovery_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
if (!$conn->query($adminRecoverySchema)) {
    error_log('Could not create admin_account_recovery: '.$conn->error);
    http_response_code(503);
    die('Admin account recovery is temporarily unavailable.');
}
$adminRecoveryRows = $conn->query(
    "INSERT IGNORE INTO admin_account_recovery (user_id)
     SELECT id FROM users WHERE role IN ('admin', 'super_admin')"
);
if (!$adminRecoveryRows) {
    error_log('Could not initialize admin account recovery records: '.$conn->error);
    http_response_code(503);
    die('Admin account recovery is temporarily unavailable.');
}

$notificationTypeColumn=$conn->query("SHOW COLUMNS FROM client_notifications LIKE 'notification_type'");
if(!$notificationTypeColumn){
    error_log('Could not inspect client_notifications schema: '.$conn->error);
} elseif($notificationTypeColumn->num_rows===0 && !$conn->query("ALTER TABLE client_notifications ADD COLUMN notification_type VARCHAR(40) NOT NULL DEFAULT 'task_completed'")){
    error_log('Could not add client_notifications.notification_type: '.$conn->error);
}

$notificationMessageColumn=$conn->query("SHOW COLUMNS FROM client_notifications LIKE 'message'");
if(!$notificationMessageColumn){
    error_log('Could not inspect client_notifications.message schema: '.$conn->error);
} elseif($notificationMessageColumn->num_rows===0 && !$conn->query("ALTER TABLE client_notifications ADD COLUMN message VARCHAR(255) NULL AFTER token_id")){
    error_log('Could not add client_notifications.message: '.$conn->error);
}

$notificationReadColumn=$conn->query("SHOW COLUMNS FROM client_notifications LIKE 'is_read'");
if(!$notificationReadColumn){
    error_log('Could not inspect client_notifications.is_read schema: '.$conn->error);
} elseif($notificationReadColumn->num_rows===0 && !$conn->query("ALTER TABLE client_notifications ADD COLUMN is_read TINYINT(1) NOT NULL DEFAULT 0 AFTER message")){
    error_log('Could not add client_notifications.is_read: '.$conn->error);
}

$tokenStatusCommentColumn=$conn->query("SHOW COLUMNS FROM tokens LIKE 'status_comment'");
if(!$tokenStatusCommentColumn){
    error_log('Could not inspect tokens.status_comment schema: '.$conn->error);
} elseif($tokenStatusCommentColumn->num_rows===0 && !$conn->query("ALTER TABLE tokens ADD COLUMN status_comment TEXT NULL AFTER status")){
    error_log('Could not add tokens.status_comment: '.$conn->error);
}

$legacyRegistrarRows=$conn->query("SELECT id FROM users WHERE role='officer_registrar'");
$legacyRegistrarMigrationSucceeded=$legacyRegistrarRows!==false;
if($legacyRegistrarRows===false){
    error_log('Could not inspect legacy officer registrar accounts: '.$conn->error);
} elseif($legacyRegistrarRows->num_rows>0){
    $disabledRegistrarHash=password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT);
    $disableRegistrar=$conn->prepare("UPDATE users SET role='passenger',password_hash=? WHERE role='officer_registrar'");
    if(!$disableRegistrar){
        error_log('Could not prepare legacy officer registrar account migration: '.$conn->error);
        $legacyRegistrarMigrationSucceeded=false;
    } elseif(!$disableRegistrar->bind_param('s',$disabledRegistrarHash)||!$disableRegistrar->execute()){
        error_log('Could not disable legacy officer registrar accounts: '.$disableRegistrar->error);
        $legacyRegistrarMigrationSucceeded=false;
    }
}
if($legacyRegistrarMigrationSucceeded && !$conn->query("ALTER TABLE users MODIFY role ENUM('passenger','data_entry','admin','control_admin','driving_admin','accounts_admin','super_admin') NOT NULL DEFAULT 'passenger'")){
    error_log('Could not remove the legacy officer registrar role: '.$conn->error);
}
@$conn->query("ALTER TABLE passenger_profiles ADD COLUMN customer_type VARCHAR(80) NULL");
@$conn->query("ALTER TABLE passenger_profiles ADD COLUMN department VARCHAR(40) NULL");
@$conn->query("ALTER TABLE tokens ADD COLUMN department VARCHAR(40) NULL");
@$conn->query("ALTER TABLE tokens MODIFY status ENUM('pending','issued','completed','cancelled') DEFAULT 'pending'");
@$conn->query("ALTER TABLE feedback ADD COLUMN token_id INT NULL");

// Upgrade/repair columns used by the current portal when an older database already exists.
$schemaRepairs = [
    "ALTER TABLE services ADD COLUMN active TINYINT(1) DEFAULT 1",
    "ALTER TABLE vehicles ADD COLUMN status VARCHAR(40) DEFAULT 'Active'",
    "ALTER TABLE bus_stands ADD COLUMN status VARCHAR(40) DEFAULT 'Active'",
    "ALTER TABLE documents ADD COLUMN active TINYINT(1) DEFAULT 1",
    "ALTER TABLE documents ADD COLUMN seed_key VARCHAR(60) NULL",
    "ALTER TABLE faqs ADD COLUMN active TINYINT(1) DEFAULT 1",
    "ALTER TABLE tokens ADD COLUMN status ENUM('pending','issued','completed','cancelled') DEFAULT 'issued'",
    "ALTER TABLE tokens ADD COLUMN address VARCHAR(255) NULL",
    "ALTER TABLE tokens ADD COLUMN district VARCHAR(80) NULL",
    "ALTER TABLE tokens ADD COLUMN completion_comment TEXT NULL",
    "ALTER TABLE feedback ADD COLUMN service_area VARCHAR(80) NULL",
    "ALTER TABLE feedback ADD COLUMN recommend ENUM('yes','no') NULL",
    "ALTER TABLE feedback ADD COLUMN service_date DATE NULL",
    "ALTER TABLE passenger_profiles ADD COLUMN permit_number VARCHAR(40) NULL",
    "ALTER TABLE passenger_profiles ADD COLUMN vehicle_registration VARCHAR(40) NULL"
];
foreach($schemaRepairs as $sql) @$conn->query($sql);
$documentSeedIndex=$conn->query("SHOW INDEX FROM documents WHERE Column_name='seed_key' AND Non_unique=0");
if(!$documentSeedIndex){
    error_log('Could not inspect documents seed index: '.$conn->error);
} elseif($documentSeedIndex->num_rows===0 && !$conn->query('CREATE UNIQUE INDEX uq_documents_seed_key ON documents(seed_key)')){
    error_log('Could not create documents seed index: '.$conn->error);
}
@$conn->query("UPDATE services SET active=1 WHERE active IS NULL");
@$conn->query("UPDATE vehicles SET status='Active' WHERE status IS NULL OR status=''");
@$conn->query("UPDATE bus_stands SET status='Active' WHERE status IS NULL OR status=''");
@$conn->query("UPDATE documents SET active=1 WHERE active IS NULL");
@$conn->query("UPDATE faqs SET active=1 WHERE active IS NULL");

// Backward-compatible repairs for older databases.
$alters=[
 "ALTER TABLE tokens ADD COLUMN user_id INT NULL AFTER token_no",
 "ALTER TABLE tokens ADD COLUMN vehicle_type VARCHAR(80) NULL AFTER route",
 "ALTER TABLE tokens ADD COLUMN vehicle_no VARCHAR(40) NULL AFTER vehicle_type",
 "ALTER TABLE tokens ADD COLUMN bus_stand VARCHAR(160) NULL AFTER vehicle_no",
 "ALTER TABLE tokens ADD COLUMN additional_details TEXT NULL AFTER purpose"
];
foreach($alters as $sql) @$conn->query($sql);

// Repair passenger profile columns if an older database already exists.
// This prevents mysqli prepare() failures when upgrading from an earlier ZIP.
$profileColumns = [
    'user_id' => 'INT NULL',
    'nic' => 'VARCHAR(30) NULL',
    'phone' => 'VARCHAR(30) NULL',
    'email' => 'VARCHAR(120) NULL',
    'address' => 'VARCHAR(255) NULL',
    'district' => 'VARCHAR(80) NULL'
];
foreach ($profileColumns as $col => $definition) {
    $safeCol = $conn->real_escape_string($col);
    $exists = $conn->query("SHOW COLUMNS FROM passenger_profiles LIKE '$safeCol'");
    if (!$exists || $exists->num_rows === 0) {
        @$conn->query("ALTER TABLE passenger_profiles ADD COLUMN `$safeCol` $definition");
    }
}
// Existing records may contain NULL values after the repair; new registrations require these fields.
@$conn->query("ALTER TABLE passenger_profiles MODIFY nic VARCHAR(30) NOT NULL");
@$conn->query("ALTER TABLE passenger_profiles MODIFY phone VARCHAR(30) NOT NULL");

// Repair officer profile columns used by the current registration and listing pages.
$officerProfileColumns = [
    'email' => 'VARCHAR(120) NULL',
    'position' => 'VARCHAR(120) NULL'
];
foreach ($officerProfileColumns as $col => $definition) {
    $exists = $conn->query("SHOW COLUMNS FROM officer_profiles LIKE '$col'");
    if (!$exists) {
        error_log('Could not inspect officer_profiles.'.$col.' schema: '.$conn->error);
    } elseif ($exists->num_rows === 0 && !$conn->query("ALTER TABLE officer_profiles ADD COLUMN `$col` $definition")) {
        error_log('Could not add officer_profiles.'.$col.': '.$conn->error);
    }
}
$legacyDesignation = $conn->query("SHOW COLUMNS FROM officer_profiles LIKE 'designation'");
$positionColumn = $conn->query("SHOW COLUMNS FROM officer_profiles LIKE 'position'");
if ($legacyDesignation && $legacyDesignation->num_rows > 0 && $positionColumn && $positionColumn->num_rows > 0) {
    if (!$conn->query("UPDATE officer_profiles SET position=designation WHERE position IS NULL OR position=''")) {
        error_log('Could not migrate officer_profiles.designation values: '.$conn->error);
    }
}
if ($positionColumn && $positionColumn->num_rows > 0 && !$conn->query("ALTER TABLE officer_profiles MODIFY position VARCHAR(120) NOT NULL")) {
    error_log('Could not enforce officer_profiles.position: '.$conn->error);
}

$faqCountResult = $conn->query("SELECT COUNT(*) c FROM faqs");
if ($faqCountResult === false) {
    error_log('Could not count FAQs: '.$conn->error);
} elseif ((int)($faqCountResult->fetch_assoc()['c'] ?? 0) === 0) {
    $faqFile=__DIR__.'/sql/faqs_400.sql';
    if(is_file($faqFile)){ $sql400=@file_get_contents($faqFile); if($sql400) @$conn->multi_query($sql400); while($conn->more_results() && $conn->next_result()){} }
}
// Seed non-admin demo staff accounts only when they do not already exist.
$demoHash=password_hash('password', PASSWORD_DEFAULT);
$users=[
 ['Admin Section Administrator','controladmin','control_admin'],
 ['Operation Section Administrator','drivingadmin','driving_admin'],
 ['Finance Section Administrator','accountsadmin','accounts_admin'],
 ['Content Data Entry','dataentry','data_entry']
];
$stmt=$conn->prepare("INSERT IGNORE INTO users(full_name,username,password_hash,role) VALUES(?,?,?,?)");
if($stmt){ foreach($users as $u){$stmt->bind_param('ssss',$u[0],$u[1],$demoHash,$u[2]);$stmt->execute();} }
else { error_log('Could not prepare demo user seeding: '.$conn->error); }
$departmentAccountNameUpdates=[
    ['Admin Section Administrator','controladmin','Control Section Administrator'],
    ['Operation Section Administrator','drivingadmin','Driving Section Administrator'],
    ['Finance Section Administrator','accountsadmin','Accounts Section Administrator']
];
$departmentNameUpdate=$conn->prepare('UPDATE users SET full_name=? WHERE username=? AND full_name=?');
if(!$departmentNameUpdate){
    error_log('Could not prepare department account name migration: '.$conn->error);
} else {
    foreach($departmentAccountNameUpdates as $nameUpdate){
        if(!$departmentNameUpdate->bind_param('sss',$nameUpdate[0],$nameUpdate[1],$nameUpdate[2])||!$departmentNameUpdate->execute()){
            error_log('Could not update a legacy department account name: '.$departmentNameUpdate->error);
        }
    }
}

$seedServices=[
 ['Passenger information / inquiry','මගී තොරතුරු / විමසීම්','Passenger Information'],
 ['Public complaint','මහජන පැමිණිල්ල','Complaints'],
 ['Operator complaint','බස් හිමිකරු / මෙහෙයුම්කරු පැමිණිල්ල','Complaints'],
 ['Route permit / new passenger service','නව මාර්ග බලපත්‍ර / මගී සේවා','Permits'],
 ['Route permit renewal','මාර්ග බලපත්‍ර අලුත් කිරීම','Permits'],
 ['Passenger service permit information','මගී සේවා අවසර පත්‍ර තොරතුරු','Permits'],
 ['Bus timetable information','බස් කාලසටහන් තොරතුරු','Timetables'],
 ['Bus fare information','බස් ගාස්තු තොරතුරු','Timetables & Fares'],
 ['Route / route map information','මාර්ග / මාර්ග සිතියම් තොරතුරු','Route Information'],
 ['Bus stand service','බස් නැවතුම් සේවා','Infrastructure'],
 ['Bus shelter service','බස් මගී ආවරණ / නැවතුම් සේවා','Infrastructure'],
 ['Bus halt place information','බස් හෝල්ට් ස්ථාන තොරතුරු','Infrastructure'],
 ['SLTB / CTB bus matter','SLTB / CTB බස් සම්බන්ධ කරුණ','State Bus'],
 ['Private bus matter','පෞද්ගලික බස් සම්බන්ධ කරුණ','Private Bus'],
 ['Three-wheeler passenger transport permit','මගී ප්‍රවාහන ත්‍රීරෝද රථ බලපත්‍ර','Three-Wheeler'],
 ['School children transport service','පාසල් ළමුන් ප්‍රවාහන සේවාව','School Transport'],
 ['Driver training','රියදුරු පුහුණුව','Training'],
 ['Conductor training','කොන්දොස්තර පුහුණුව','Training'],
 ['Point controller training','Point Controller පුහුණුව','Training'],
 ['Schedules officer training','Schedules Officer පුහුණුව','Training'],
 ['Passenger safety program','මගී ආරක්ෂණ වැඩසටහන','Safety'],
 ['Transport professional training / certificates','ප්‍රවාහන වෘත්තීය පුහුණු / සහතික','Training'],
 ['Bus service / route information','බස් සේවා / මාර්ග තොරතුරු','Passenger Information'],
 ['Other authority service','වෙනත් අධිකාරි සේවාවක්','Other']
];
$serviceCountResult=$conn->query("SELECT COUNT(*) c FROM services");
if(!$serviceCountResult){
    error_log('Could not count services: '.$conn->error);
} elseif((int)($serviceCountResult->fetch_assoc()['c']??0)===0){
    $s=$conn->prepare("INSERT INTO services(name_en,name_si,category,active) VALUES(?,?,?,1)");
    if(!$s){error_log('Could not prepare service seeding: '.$conn->error);}
    else {foreach($seedServices as $x){$s->bind_param('sss',$x[0],$x[1],$x[2]);$s->execute();}}
} else { @$conn->query("UPDATE services SET active=1 WHERE active IS NULL OR active=0"); }
$seedStands=[['Galle Bus Stand','Galle','Galle District'],['Matara Bus Stand','Matara','Matara District'],['Hambantota Bus Stand','Hambantota','Hambantota District'],['Tangalle Bus Stand','Hambantota','Hambantota District'],['Ambalangoda Bus Stand','Galle','Galle District'],['Akuressa Bus Stand','Matara','Matara District']];
$standCountResult=$conn->query("SELECT COUNT(*) c FROM bus_stands");
if(!$standCountResult){error_log('Could not count bus stands: '.$conn->error);}
elseif((int)($standCountResult->fetch_assoc()['c']??0)===0){
    $s=$conn->prepare("INSERT INTO bus_stands(name,district,address) VALUES(?,?,?)");
    if(!$s){error_log('Could not prepare bus stand seeding: '.$conn->error);}
    else {foreach($seedStands as $x){$s->bind_param('sss',$x[0],$x[1],$x[2]);$s->execute();}}
}
$seedVehicles=[['SLTB Bus','NA-1234','Sri Lanka Transport Board','Galle - Matara'],['Private Bus','NB-5678','Demo Private Operator','Matara - Galle'],['Three-Wheeler','WP-3456','Demo Passenger Service','Galle'],['School Van','NC-7890','Demo School Transport','Matara']];
$vehicleCountResult=$conn->query("SELECT COUNT(*) c FROM vehicles");
if(!$vehicleCountResult){error_log('Could not count vehicles: '.$conn->error);}
elseif((int)($vehicleCountResult->fetch_assoc()['c']??0)===0){
    $s=$conn->prepare("INSERT INTO vehicles(vehicle_type,registration_no,operator_name,route) VALUES(?,?,?,?)");
    if(!$s){error_log('Could not prepare vehicle seeding: '.$conn->error);}
    else {foreach($seedVehicles as $x){$s->bind_param('ssss',$x[0],$x[1],$x[2],$x[3]);$s->execute();}}
}
$docs=[
 ['Conductor License Application','කොන්දොස්තර බලපත්‍ර අයදුම්පත','Conductor_License_Application.pdf'],
 ['Conductor Medical Examination Report','කොන්දොස්තර වෛද්‍ය පරීක්ෂණ වාර්තාව','Conductor_Medical_Examination_Report.pdf'],
 ['Driver Medical Examination Report','රියදුරු වෛද්‍ය පරීක්ෂණ වාර්තාව','Drivers_Medical_Examination_Report.pdf'],
 ['Omnibus Fitness Report','බස් රථ යෝග්‍යතා වාර්තාව','Omini_Bus_Fitness_Report.pdf'],
 ['Route Permit Extension Application','මාර්ග බලපත්‍ර දිගු කිරීමේ අයදුම්පත','Route_Permit_Extend_Application.pdf'],
 ['Route Permit Transfer Request Application (Relatives)','මාර්ග බලපත්‍රය ඥාතියෙකුට පැවරීමේ ඉල්ලුම්පත','Route_Permit_Transfer_Request_Application-Relatives.pdf'],
 ['Route Permit Transfer Request Application','මාර්ග බලපත්‍ර පැවරීමේ ඉල්ලුම්පත','Route_permit_Transfer_Request_Application.pdf']
];
$findDoc=$conn->prepare('SELECT id FROM documents WHERE seed_key=? OR (seed_key IS NULL AND file_name=?) LIMIT 1');
$markDocSeed=$conn->prepare('UPDATE documents SET seed_key=? WHERE id=? AND seed_key IS NULL');
$insertDoc=$conn->prepare('INSERT IGNORE INTO documents(title_en,title_si,file_name,file_path,seed_key) VALUES(?,?,?,?,?)');
if(!$findDoc){error_log('Could not prepare document lookup: '.$conn->error);}
if(!$markDocSeed){error_log('Could not prepare document seed migration: '.$conn->error);}
if(!$insertDoc){error_log('Could not prepare document seeding: '.$conn->error);}
if($findDoc && $markDocSeed && $insertDoc){
    foreach($docs as $index=>$doc){
        $path='documents/'.$doc[2];
        if(!is_file(__DIR__.'/'.$path)) continue;
        $seedKey='document_'.str_pad((string)($index+1),2,'0',STR_PAD_LEFT);
        $findDoc->bind_param('ss',$seedKey,$doc[2]);
        if(!$findDoc->execute()){error_log('Could not look up document '.$doc[2].': '.$findDoc->error);continue;}
        $findResult=$findDoc->get_result();
        if(!$findResult){error_log('Could not read document '.$doc[2].': '.$findDoc->error);continue;}
        $found=$findResult->fetch_assoc();
        if($found){
            $documentId=(int)$found['id'];
            $markDocSeed->bind_param('si',$seedKey,$documentId);
            if(!$markDocSeed->execute()){error_log('Could not mark seeded document '.$doc[2].': '.$markDocSeed->error);}
        } else {
            $insertDoc->bind_param('sssss',$doc[0],$doc[1],$doc[2],$path,$seedKey);
            if(!$insertDoc->execute()){error_log('Could not seed document '.$doc[2].': '.$insertDoc->error);}
        }
    }
}
$homeDocumentDefaults=require __DIR__.'/includes/application_documents.php';
$homeDocumentInsert=$conn->prepare('INSERT IGNORE INTO home_documents(label_en,label_si,label_ta,file_name,file_path,active,sort_order,seed_key) VALUES(?,?,?,?,?,1,?,?)');
$homeDocumentAttachFile=$conn->prepare("UPDATE home_documents SET file_name=?,file_path=? WHERE seed_key=? AND (file_path IS NULL OR file_path='')");
$homeDocumentRenameTransfer=$conn->prepare('UPDATE home_documents SET label_en=IF(label_en=?, ?, label_en),label_si=IF(label_si IN(?,?), ?, label_si),label_ta=IF(label_ta=?, ?, label_ta) WHERE seed_key=?');
$homeDocumentRenameEntitlement=$conn->prepare('UPDATE home_documents SET label_en=IF(label_en=?, ?, label_en),label_si=IF(label_si=?, ?, label_si),label_ta=IF(label_ta=?, ?, label_ta) WHERE seed_key=?');
$homeDocumentReplaceEntitlementFile=$conn->prepare("UPDATE home_documents SET file_name=?,file_path=? WHERE seed_key=? AND (file_path IS NULL OR file_path='' OR file_path='documents/permit-amendment-owner-deceased.pdf')");
$homeDocumentRenameBusStop=$conn->prepare('UPDATE home_documents SET label_en=IF(label_en=?, ?, label_en),label_si=IF(label_si=?, ?, label_si),label_ta=IF(label_ta=?, ?, label_ta) WHERE seed_key=?');
if(!$homeDocumentInsert){
    error_log('Could not prepare home page document seeding: '.$conn->error);
}else{
    if(!$homeDocumentAttachFile) error_log('Could not prepare home page document file update: '.$conn->error);
    if(!$homeDocumentRenameTransfer) error_log('Could not prepare home page transfer label update: '.$conn->error);
    if(!$homeDocumentRenameEntitlement) error_log('Could not prepare home page entitlement label update: '.$conn->error);
    if(!$homeDocumentReplaceEntitlementFile) error_log('Could not prepare home page entitlement file update: '.$conn->error);
    if(!$homeDocumentRenameBusStop) error_log('Could not prepare home page bus stop label update: '.$conn->error);
    $englishHomeDocuments=$homeDocumentDefaults['en']['documents']??[];
    foreach($englishHomeDocuments as $index=>$englishDocument){
        $sinhalaDocument=$homeDocumentDefaults['si']['documents'][$index]??null;
        $tamilDocument=$homeDocumentDefaults['ta']['documents'][$index]??null;
        if(!is_array($sinhalaDocument)||!is_array($tamilDocument)){
            error_log('Could not seed home page document '.($index+1).': translated labels are missing.');
            continue;
        }
        $fileName=$englishDocument['file']??null;
        $filePath=is_string($fileName)&&$fileName!==''?'documents/'.$fileName:null;
        $sortOrder=$index+1;
        $seedKey='home_guide_'.str_pad((string)$sortOrder,2,'0',STR_PAD_LEFT);
        $labelEn=(string)($englishDocument['label']??'');
        $labelSi=(string)($sinhalaDocument['label']??'');
        $labelTa=(string)($tamilDocument['label']??'');
        $homeDocumentInsert->bind_param('sssssis',$labelEn,$labelSi,$labelTa,$fileName,$filePath,$sortOrder,$seedKey);
        if(!$homeDocumentInsert->execute()){
            error_log('Could not seed home page document '.$seedKey.': '.$homeDocumentInsert->error);
        }
        if($seedKey==='home_guide_04' && $filePath!==null && $homeDocumentAttachFile){
            if(!$homeDocumentAttachFile->bind_param('sss',$fileName,$filePath,$seedKey)||!$homeDocumentAttachFile->execute()){
                error_log('Could not attach file to home page document '.$seedKey.': '.$homeDocumentAttachFile->error);
            }
        }
        if($seedKey==='home_guide_10' && $homeDocumentRenameTransfer){
            $oldLabelEn='Bus Transfer';$oldLabelSi='බස් රථ පැවරීම';$previousLabelSi='අවසර පත්‍රය පැවරීම / හිමිකාරිත්වය විධිමත් කිරීම';$oldLabelTa='பஸ் மாற்றம்';
            if(!$homeDocumentRenameTransfer->bind_param('ssssssss',$oldLabelEn,$labelEn,$oldLabelSi,$previousLabelSi,$labelSi,$oldLabelTa,$labelTa,$seedKey)||!$homeDocumentRenameTransfer->execute()){
                error_log('Could not update home page transfer label '.$seedKey.': '.$homeDocumentRenameTransfer->error);
            }
        }
        if($seedKey==='home_guide_02' && $homeDocumentRenameEntitlement){
            $oldLabelEn='Exercise of ownership rights';$oldLabelSi='හිමිකම් ක්‍රියාත්මක කිරීම';$oldLabelTa='உரிமை உரிமைகளைப் பயன்படுத்துதல்';
            if(!$homeDocumentRenameEntitlement->bind_param('sssssss',$oldLabelEn,$labelEn,$oldLabelSi,$labelSi,$oldLabelTa,$labelTa,$seedKey)||!$homeDocumentRenameEntitlement->execute()){
                error_log('Could not update home page entitlement label '.$seedKey.': '.$homeDocumentRenameEntitlement->error);
            }
        }
        if($seedKey==='home_guide_02' && $filePath!==null && $homeDocumentReplaceEntitlementFile){
            if(!$homeDocumentReplaceEntitlementFile->bind_param('sss',$fileName,$filePath,$seedKey)||!$homeDocumentReplaceEntitlementFile->execute()){
                error_log('Could not update home page entitlement file '.$seedKey.': '.$homeDocumentReplaceEntitlementFile->error);
            }
        }
        if($seedKey==='home_guide_07' && $homeDocumentRenameBusStop){
            $oldLabelEn='Access to bus stand facilities(NTC)';$oldLabelSi='බස් නැවතුම්පොළ පහසුකම් ලබාගැනීම';$oldLabelTa='பேருந்து நிலைய வசதிகளை அணுகுதல்';
            if(!$homeDocumentRenameBusStop->bind_param('sssssss',$oldLabelEn,$labelEn,$oldLabelSi,$labelSi,$oldLabelTa,$labelTa,$seedKey)||!$homeDocumentRenameBusStop->execute()){
                error_log('Could not update home page bus stop label '.$seedKey.': '.$homeDocumentRenameBusStop->error);
            }
        }
    }
}
$homeServiceCatalog=require __DIR__.'/includes/service_details.php';
$homeServiceFindDocument=$conn->prepare('SELECT id FROM home_documents WHERE seed_key=? LIMIT 1');
$homeServiceInsertDetails=$conn->prepare('INSERT IGNORE INTO home_service_details(home_document_id,heading_en,heading_si,heading_ta,content_en,content_si,content_ta,note_en,note_si,note_ta) VALUES(?,?,?,?,?,?,?,?,?,?)');
$homeServiceInsertFile=$conn->prepare('INSERT IGNORE INTO home_service_files(home_document_id,title_en,title_si,title_ta,file_name,file_path,sort_order,active) VALUES(?,?,?,?,?,?,?,1)');
if(!$homeServiceFindDocument||!$homeServiceInsertDetails||!$homeServiceInsertFile){
    error_log('Could not prepare home service default migration: '.$conn->error);
}else{
    $genericHeadings=['en'=>'Service information','si'=>'සේවා තොරතුරු','ta'=>'சேவைத் தகவல்'];
    $genericSectionHeadings=['en'=>'Requirements and information','si'=>'අවශ්‍යතා සහ තොරතුරු','ta'=>'தேவைகள் மற்றும் தகவல்'];
    for($homeServiceOrder=1;$homeServiceOrder<=10;$homeServiceOrder++){
        $homeServiceSeedKey='home_guide_'.str_pad((string)$homeServiceOrder,2,'0',STR_PAD_LEFT);
        $homeServiceSlug=home_document_service_key(['seed_key'=>$homeServiceSeedKey]);
        if($homeServiceSlug===null||!isset($homeServiceCatalog[$homeServiceSlug])) continue;
        $homeServiceEntry=$homeServiceCatalog[$homeServiceSlug];
        $homeServiceFindDocument->bind_param('s',$homeServiceSeedKey);
        if(!$homeServiceFindDocument->execute()){
            error_log('Could not find home service '.$homeServiceSeedKey.': '.$homeServiceFindDocument->error);
            continue;
        }
        $homeServiceDocument=$homeServiceFindDocument->get_result()->fetch_assoc();
        if(!$homeServiceDocument) continue;
        $homeServiceDocumentId=(int)$homeServiceDocument['id'];
        $homeServiceHeadings=[];
        $homeServiceContents=[];
        $homeServiceNotes=[];
        foreach(['en','si','ta'] as $homeServiceLanguage){
            $homeServiceHeadings[$homeServiceLanguage]=$homeServiceEntry['checklist_title'][$homeServiceLanguage]??$genericHeadings[$homeServiceLanguage];
            $homeServiceNotes[$homeServiceLanguage]=$homeServiceEntry['checklist_note'][$homeServiceLanguage]??'';
            if(isset($homeServiceEntry['checklist_sections'])){
                $homeServiceLines=[];
                foreach($homeServiceEntry['checklist_sections'] as $homeServiceSectionIndex=>$homeServiceSection){
                    $sectionTitle=$homeServiceSection['title'][$homeServiceLanguage]??'';
                    if($sectionTitle!=='') $homeServiceLines[]=$sectionTitle.':';
                    foreach($homeServiceSection['items'][$homeServiceLanguage]??[] as $homeServiceItem){
                        $homeServiceLines[]='- '.$homeServiceItem;
                    }
                    if($homeServiceSectionIndex<count($homeServiceEntry['checklist_sections'])-1) $homeServiceLines[]='';
                }
                $homeServiceContents[$homeServiceLanguage]=trim(implode("\n",$homeServiceLines));
                $homeServiceHeadings[$homeServiceLanguage]=$genericSectionHeadings[$homeServiceLanguage];
            }else{
                $homeServiceItems=$homeServiceEntry['required_documents'][$homeServiceLanguage]??[];
                $homeServiceContents[$homeServiceLanguage]=is_array($homeServiceItems)?implode("\n",$homeServiceItems):'';
            }
        }
        $homeServiceInsertDetails->bind_param(
            'isssssssss',
            $homeServiceDocumentId,
            $homeServiceHeadings['en'],
            $homeServiceHeadings['si'],
            $homeServiceHeadings['ta'],
            $homeServiceContents['en'],
            $homeServiceContents['si'],
            $homeServiceContents['ta'],
            $homeServiceNotes['en'],
            $homeServiceNotes['si'],
            $homeServiceNotes['ta']
        );
        if(!$homeServiceInsertDetails->execute()){
            error_log('Could not seed home service details '.$homeServiceSeedKey.': '.$homeServiceInsertDetails->error);
            continue;
        }
        $homeServiceFiles=$homeServiceEntry['download_documents']??[];
        if(!is_array($homeServiceFiles)&&!empty($homeServiceEntry['pdf_path'])) $homeServiceFiles=[];
        if(empty($homeServiceFiles)&&!empty($homeServiceEntry['pdf_path'])){
            $homeServiceApplication=$homeServiceEntry['application']??[];
            $homeServiceFiles=[[
                'title'=>[
                    'en'=>$homeServiceApplication['en']['title']??$homeServiceEntry['title']['en'],
                    'si'=>$homeServiceApplication['si']['title']??$homeServiceEntry['title']['si'],
                    'ta'=>$homeServiceApplication['ta']['title']??$homeServiceEntry['title']['ta']
                ],
                'file_path'=>$homeServiceEntry['pdf_path'],
                'download_name'=>$homeServiceEntry['pdf_download_name']??basename($homeServiceEntry['pdf_path'])
            ]];
        }
        foreach($homeServiceFiles as $homeServiceFileOrder=>$homeServiceFile){
            $homeServiceFilePath=$homeServiceFile['file_path']??'';
            if(!is_string($homeServiceFilePath)||$homeServiceFilePath===''||!is_file(__DIR__.'/'.$homeServiceFilePath)){
                error_log('Could not seed missing home service PDF for '.$homeServiceSeedKey.': '.$homeServiceFilePath);
                continue;
            }
            $homeServiceFileTitles=[];
            foreach(['en','si','ta'] as $homeServiceLanguage){
                $homeServiceFileTitles[$homeServiceLanguage]=$homeServiceFile['title'][$homeServiceLanguage]??$homeServiceEntry['title'][$homeServiceLanguage];
            }
            $homeServiceFileName=basename($homeServiceFile['download_name']??$homeServiceFilePath);
            $homeServiceFileSortOrder=$homeServiceFileOrder+1;
            $homeServiceInsertFile->bind_param(
                'isssssi',
                $homeServiceDocumentId,
                $homeServiceFileTitles['en'],
                $homeServiceFileTitles['si'],
                $homeServiceFileTitles['ta'],
                $homeServiceFileName,
                $homeServiceFilePath,
                $homeServiceFileSortOrder
            );
            if(!$homeServiceInsertFile->execute()){
                error_log('Could not seed home service PDF '.$homeServiceFilePath.': '.$homeServiceInsertFile->error);
            }
        }
    }
}
?>