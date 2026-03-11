<?php
define('DB_HOST','localhost');
define('DB_USER','root');
define('DB_PASS','');
define('DB_NAME','university_voting');
define('DB_CHARSET','utf8mb4');
define('INDEX_MIN',5230100800);
define('INDEX_MAX',5230100899);
define('MAX_LOGIN_ATTEMPTS',5);
define('LOCKOUT_TIME',900);
define('SESSION_LIFETIME',3600);
define('APP_NAME','UniVote');
define('APP_FULL_NAME','University Online Voting System');
define('UPLOAD_PATH',__DIR__.'/../uploads/');
define('UPLOAD_MAX_SIZE',2097152);
define('ALLOWED_EXT',['jpg','jpeg','png','webp']);

if(session_status()===PHP_SESSION_NONE){
    ini_set('session.cookie_httponly',1);
    ini_set('session.cookie_secure',0);
    ini_set('session.cookie_samesite','Strict');
    ini_set('session.gc_maxlifetime',SESSION_LIFETIME);
    session_start();
}

function getDB(){
    static $pdo=null;
    if($pdo===null){
        try{
            $dsn="mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=".DB_CHARSET;
            $opts=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false];
            $pdo=new PDO($dsn,DB_USER,DB_PASS,$opts);
        }catch(PDOException $e){error_log("DB Error:".$e->getMessage());die("Database error.");}
    }
    return $pdo;
}

function generateCSRF(){
    if(empty($_SESSION['csrf_token'])){$_SESSION['csrf_token']=bin2hex(random_bytes(32));}
    return $_SESSION['csrf_token'];
}

function verifyCSRF($token){
    if(empty($_SESSION['csrf_token'])||!hash_equals($_SESSION['csrf_token'],$token)){http_response_code(403);die('CSRF validation failed.');}
    return true;
}

function e($s){return htmlspecialchars((string)$s,ENT_QUOTES|ENT_HTML5,'UTF-8');}

function validateIndexNumber($idx){
    $idx=trim($idx);
    if(!ctype_digit($idx))return false;
    $n=(float)$idx;
    return($n>=INDEX_MIN&&$n<=INDEX_MAX);
}

function checkBruteForce($idx,$ip){
    $db=getDB();
    $cutoff=date('Y-m-d H:i:s',time()-LOCKOUT_TIME);
    $st=$db->prepare("SELECT COUNT(*) as c FROM login_attempts WHERE (index_number=? OR ip_address=?) AND attempted_at>?");
    $st->execute([$idx,$ip,$cutoff]);
    return $st->fetch()['c']>=MAX_LOGIN_ATTEMPTS;
}

function logFailedLogin($idx,$ip){
    $db=getDB();
    $db->prepare("INSERT INTO login_attempts(index_number,ip_address) VALUES(?,?)")->execute([$idx,$ip]);
}

function getClientIP(){
    $ip=$_SERVER['REMOTE_ADDR']??'0.0.0.0';
    if(!empty($_SERVER['HTTP_X_FORWARDED_FOR'])){$ip=explode(',',$_SERVER['HTTP_X_FORWARDED_FOR'])[0];}
    return filter_var(trim($ip),FILTER_VALIDATE_IP)?:'0.0.0.0';
}

function requireStudentLogin(){
    if(empty($_SESSION['student_id'])||empty($_SESSION['student_logged_in'])){header('Location: login.php');exit;}
}

function requireAdminLogin(){
    if(empty($_SESSION['admin_id'])||empty($_SESSION['admin_logged_in'])){header('Location: login.php');exit;}
}

// Auto-close election if past 6pm on voting day
function getElectionStatus(){
    $db=getDB();
    $election=$db->query("SELECT * FROM election_settings LIMIT 1")->fetch();
    if($election && $election['is_active']){
        $now=time();
        $end=strtotime($election['end_date']);
        if($now>=$end){
            // Auto-close
            $db->query("UPDATE election_settings SET is_active=0 LIMIT 1");
            $election['is_active']=0;
        }
    }
    return $election;
}

// Check if voting is currently open (between 6am-6pm on voting day)
function isVotingOpen(){
    $election=getElectionStatus();
    if(!$election||!$election['is_active'])return false;
    $now=time();
    $start=strtotime($election['start_date']);
    $end=strtotime($election['end_date']);
    return($now>=$start&&$now<=$end);
}

function flash($type,$msg){$_SESSION['flash']=['type'=>$type,'msg'=>$msg];}
function getFlash(){if(!empty($_SESSION['flash'])){$f=$_SESSION['flash'];unset($_SESSION['flash']);return $f;}return null;}
