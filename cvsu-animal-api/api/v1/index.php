<?php
declare(strict_types=1);
ini_set('display_errors','0');
ini_set('log_errors','1');
date_default_timezone_set('Asia/Manila');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
require __DIR__.'/config.php';
require dirname(__DIR__,2).'/php/rate_limit.php';
const STATES = ['Pending','Verified','In Progress','Resolved'];
const CONDITIONS = ['Injured','Sick','Weak','Aggressive','Dead','Other'];
function out(int $code, array $payload = []): void {
    http_response_code($code);
    if ($code !== 204) echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    exit;
}
function fail(int $code, string $msg, array $errors = []): void {
    $r = ['success'=>false,'message'=>$msg];
    if ($errors) $r['errors']=$errors;
    out($code,$r);
}
function ok(int $code,string $msg,mixed $data=null,array $extra=[]): void {
    $r=['success'=>true,'message'=>$msg];
    if ($data!==null) $r['data']=$data;
    out($code,$r+$extra);
}
function invalid(array $errors): void { if ($errors) fail(422,'Validation failed',$errors); }
function db(): mysqli {
    static $c=null;
    if ($c===null) {
        mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
        $c=new mysqli(API_DB_HOST,API_DB_USER,API_DB_PASSWORD,API_DB_NAME,API_DB_PORT);
        $c->set_charset('utf8mb4'); $c->query("SET time_zone = '+08:00'");
    }
    return $c;
}
function q(string $sql,array $args=[]): mysqli_stmt {
    $statement = db()->prepare($sql);
    if ($args) {
        $statement->bind_param(str_repeat('s', count($args)), ...$args);
    }
    $statement->execute();
    return $statement;
}
function one(string $sql,array $args=[]): ?array { return q($sql,$args)->get_result()->fetch_assoc() ?: null; }
function rows(string $sql,array $args=[]): array { return q($sql,$args)->get_result()->fetch_all(MYSQLI_ASSOC); }
function jsonBody(): array {
    $type=strtolower(trim(explode(';',$_SERVER['CONTENT_TYPE']??'')[0]));
    if ($type!=='application/json') fail(400,'Expected application/json');
    try { $v=json_decode(file_get_contents('php://input'),false,512,JSON_THROW_ON_ERROR); }
    catch (JsonException $e) { fail(400,'Invalid JSON body'); }
    if (!is_object($v)) fail(400,'JSON body must be an object');
    return (array)$v;
}
function textField(array $b,string $k,int $max,array &$e,bool $required=true,bool $bytes=false): ?string {
    if (!array_key_exists($k,$b) || $b[$k]===null) { if($required) $e[$k]="$k is required"; return null; }
    if (!is_string($b[$k])) { $e[$k]="$k must be text"; return null; }
    $v=trim($b[$k]);
    if ($v==='' && $required) $e[$k]="$k is required";
    elseif (($bytes?strlen($v):mb_strlen($v,'UTF-8'))>$max) $e[$k]="$k must not exceed $max ".($bytes?'bytes':'characters');
    return $v;
}
function reportFields(array $b,bool $create): array {
    $e=[];$v=[];
    $fields=['animal_type'=>100,'animal_condition'=>100,'description'=>2000,'building_area'=>150,'specific_location'=>255,'coordinates'=>100];
    if ($create) $fields+=['reporter_name'=>100,'reporter_email'=>150,'reporter_phone'=>30];
    foreach($fields as $k=>$max) $v[$k]=textField($b,$k,$max,$e);
    if (!isset($e['animal_type'])&&!in_array($v['animal_type'],['Dog','Cat'],true)) $e['animal_type']='Animal type must be Dog or Cat';
    if (!isset($e['animal_condition'])&&!in_array($v['animal_condition'],CONDITIONS,true)) $e['animal_condition']='Condition must be Injured, Sick, Weak, Aggressive, Dead, or Other';
    if (!isset($e['description']) && mb_strlen($v['description'],'UTF-8')<10) $e['description']='Description must be at least 10 characters';
    if (!isset($e['coordinates'])) {
        if (!preg_match('/^Lat:\s*([+-]?\d+(?:\.\d+)?),\s*Lng:\s*([+-]?\d+(?:\.\d+)?)$/D',$v['coordinates'],$m)||abs((float)$m[1])>90||abs((float)$m[2])>180) $e['coordinates']='Coordinates must use valid Lat/Lng format';
    }
    if($create){
        if(!isset($e['reporter_email'])&&!filter_var($v['reporter_email'],FILTER_VALIDATE_EMAIL)) $e['reporter_email']='Email address is not valid';
        if(!isset($e['reporter_phone'])) {
            $p=preg_replace('/[\s-]+/','',$v['reporter_phone']);
            if(!preg_match('/^(?:09\d{9}|\+639\d{9})$/D',$p)) $e['reporter_phone']='Phone number must be a valid 09 or +639 mobile number';
            else $v['reporter_phone']=$p;
        }
    }
    invalid($e); return $v;
}
function rate(string $action,int $max,int $seconds): void {
    $r=checkRateLimit(db(),$action,$max,$seconds);
    if(!$r['allowed']) {header('Retry-After: '.$r['retry_after']); fail(429,'Too many requests. Please try again later.');}
}
function startSession(): void {
    global $apiBasePath;
    if(session_status()===PHP_SESSION_ACTIVE)return;
    ini_set('session.use_strict_mode','1'); ini_set('session.use_only_cookies','1'); ini_set('session.use_trans_sid','0');
    ini_set('session.gc_maxlifetime',(string)(API_SESSION_TIMEOUT+300));
    session_name('PHPSESSID');
    // Keep the URL-encoded project prefix so Postman matches the cookie path.
    $path = $apiBasePath;
    session_set_cookie_params(['lifetime'=>0,'path'=>$path,'secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','httponly'=>true,'samesite'=>'Lax']);
    session_start();
}
function endSession(): void {
    $_SESSION=[]; $p=session_get_cookie_params();
    setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>$p['path'],'domain'=>$p['domain'],'secure'=>$p['secure'],'httponly'=>true,'samesite'=>'Lax']);
    session_destroy();
}
function auth(bool $admin=false,bool $csrf=false): void {
    startSession();
    if(!isset($_SESSION['user'],$_SESSION['last_activity'])||time()-$_SESSION['last_activity']>=API_SESSION_TIMEOUT){endSession();fail(401,'Unauthorized. Please log in first.');}
    $role=$_SESSION['user']['role']??'';
    if(!in_array($role,['admin','responder'],true)) fail(403,'You do not have permission to perform this action.');
    if($admin&&$role!=='admin') fail(403,'You do not have permission to delete reports');
    if($csrf&&(!isset($_SESSION['csrf_token'])||!hash_equals($_SESSION['csrf_token'],$_SERVER['HTTP_X_CSRF_TOKEN']??''))) fail(403,'Invalid or missing CSRF token');
    $_SESSION['last_activity']=time();
}
function findReport(int $id,bool $lock=false): array {
    $r=one('SELECT * FROM reports WHERE id=?'.($lock?' FOR UPDATE':''),[$id]);
    if(!$r) fail(404,'Report not found'); return $r;
}
function publicReport(string $code,bool $lock=false): array {
    if(!preg_match('/^RPT-(?:[A-F0-9]{16}|[0-9]{10})$/D',$code)) fail(404,'Report not found');
    $r=one('SELECT * FROM reports WHERE report_id=?'.($lock?' FOR UPDATE':''),[$code]);
    if(!$r) fail(404,'Report not found');return $r;
}
function tx(callable $fn): mixed { $c=db();$c->begin_transaction();try{$v=$fn();$c->commit();return $v;}catch(Throwable $e){$c->rollback();throw $e;} }
function imageRows(string $code): array {return rows('SELECT id AS image_id,file_name,image_path,created_at FROM report_images WHERE report_id=? ORDER BY id',[$code]);}
function safeUnlink(?string $path): void {
    if($path && preg_match('#^uploads/[a-f0-9]{32}\.(?:jpg|png)$#D',$path)) { $f=dirname(__DIR__,2).'/'.$path; if(is_file($f)) @unlink($f); }
}
function route(string $path,string $method): array {
    $routes=[
        ['#^/reports$#D',['POST'=>'create','GET'=>'list']],
        ['#^/track/([^/]+)/images$#D',['POST'=>'photo']],
        ['#^/track/([^/]+)$#D',['GET'=>'track']],
        ['#^/auth/login$#D',['POST'=>'login']],
        ['#^/auth/logout$#D',['POST'=>'logout']],
        ['#^/reports/([1-9][0-9]{0,9})/status$#D',['PATCH'=>'status']],
        ['#^/reports/([1-9][0-9]{0,9})/responses$#D',['POST'=>'response']],
        ['#^/reports/([1-9][0-9]{0,9})$#D',['GET'=>'detail','PUT'=>'edit','DELETE'=>'delete']]
    ];
    foreach($routes as [$re,$methods]) if(preg_match($re,$path,$m)){
        if(!isset($methods[$method])) { header('Allow: '.implode(', ',array_keys($methods)));fail(405,'Method not allowed'); }
        return [$methods[$method],$m[1]??null];
    }
    fail(404,'Route not found');
}
try {
    if(!in_array($_SERVER['REMOTE_ADDR']??'', ['127.0.0.1','::1','::ffff:127.0.0.1'],true)) fail(403,'This API testing copy accepts local requests only');
    $uri=parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH);
    if (!is_string($uri) || !preg_match('#^(.*/api/v1)(?:/index\.php)?(/.*)?$#D', $uri, $match)) {
        fail(404, 'Route not found');
    }
    $apiBasePath = $match[1];
    $path = rtrim($match[2] ?? '', '/') ?: '/';
    [$op,$arg]=route($path,$_SERVER['REQUEST_METHOD']??'GET');
    switch($op){
        case 'create':
            rate('api_submit_report',5,600);
            $v=reportFields(jsonBody(),true); $code='RPT-'.strtoupper(bin2hex(random_bytes(8)));
            $stmt=q('INSERT INTO reports (report_id,animal_type,animal_condition,description,building_area,specific_location,coordinates,reporter_name,reporter_email,reporter_phone) VALUES (?,?,?,?,?,?,?,?,?,?)',[$code,...array_values($v)]);
            $id=(int)$stmt->insert_id;
            ok(201,'Report submitted successfully',['report_id'=>$code,'status'=>'Pending','id'=>$id]);
        case 'photo':
            rate('api_track_report',30,60);
            $code=strtoupper($arg); publicReport($code);
            $f=$_FILES['photo']??null; $e=[];
            if(!is_array($f)||!isset($f['error'])||!is_int($f['error'])) $e['photo']='A photo is required';
            elseif(in_array($f['error'],[UPLOAD_ERR_INI_SIZE,UPLOAD_ERR_FORM_SIZE],true)) $e['photo']='Photo must not exceed 10 MB';
            elseif($f['error']!==UPLOAD_ERR_OK||!is_uploaded_file($f['tmp_name'])) $e['photo']='A valid uploaded photo is required';
            elseif($f['size']>10*1024*1024) $e['photo']='Photo must not exceed 10 MB';
            else {
                $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
                $info=@getimagesize($f['tmp_name']);
                $ext=['image/jpeg'=>'jpg','image/png'=>'png'][$mime]??null;
                if(!$ext||!$info||($info['mime']??'')!==$mime) $e['photo']='Only JPG and PNG photos are allowed';
            }
            invalid($e);
            $name=bin2hex(random_bytes(16)).'.'.$ext; $rel='uploads/'.$name; $dest=dirname(__DIR__,2).'/'.$rel;
            $moved=false;
            try { $data=tx(function()use($code,$f,$name,$rel,$dest,&$moved){
                $r=publicReport($code,true);
                if($r['status']!=='Pending'||$r['is_archived']) fail(422,'Validation failed',['photo'=>'Report must still be Pending']);
                $n=(int)one('SELECT COUNT(*) AS n FROM report_images WHERE report_id=?',[$code])['n'];
                // Existing legacy first photo counts toward the five-photo limit.
                if($n===0&&!empty($r['image_path'])) { q('INSERT INTO report_images (report_id,file_name,image_path) VALUES (?,?,?)',[$code,basename($r['image_path']),$r['image_path']]); $n=1; }
                if($n>=5) fail(422,'Validation failed',['photo'=>'Maximum of five photos per report']);
                if(!move_uploaded_file($f['tmp_name'],$dest)) throw new RuntimeException('Upload storage failed');
                $moved=true;
                $stmt=q('INSERT INTO report_images (report_id,file_name,image_path) VALUES (?,?,?)',[$code,$name,$rel]);$id=(int)$stmt->insert_id;
                if($n===0) q('UPDATE reports SET image_path=? WHERE report_id=?',[$rel,$code]);
                return ['image_id'=>$id,'file_name'=>$name,'image_count'=>$n+1,'report_id'=>$code,'image_path'=>$rel];
            }); }catch(Throwable $e){if($moved)safeUnlink($rel);throw $e;}
            ok(201,'Photo uploaded successfully',$data);
        case 'track':
            rate('api_track_report',30,60); $r=publicReport(strtoupper($arg));
            $data=array_intersect_key($r,array_flip(['report_id','animal_type','animal_condition','building_area','specific_location','submitted_at','status']));
            $data['updates']=rows('SELECT action_taken,response_at FROM case_responses WHERE report_id=? ORDER BY response_at,id',[$r['report_id']]);
            ok(200,'Report found',$data);
        case 'login':
            $b=jsonBody();$e=[];$u=textField($b,'username',100,$e);$pw=textField($b,'password',1024,$e,true,true);invalid($e);
            rate('api_admin_login',5,900);
            $r=one('SELECT id AS user_id,username,full_name,role,password_hash FROM api_users WHERE username=?',[$u]);
            // Constant fallback bcrypt hash limits username timing differences.
            $hash=$r['password_hash']??'$2y$12$2eptItYsPTs8unsqU6JZT.dqMSwVsuiDYRR1hdSA/Uk9a/vPberUe';
            $valid=password_verify($b['password'],$hash);
            if(!$r||!$valid) fail(401,'Invalid username or password');
            resetRateLimit(db(),'api_admin_login'); startSession(); session_regenerate_id(true);
            unset($r['password_hash'],$r['username']);$r['user_id']=(int)$r['user_id'];
            $_SESSION=['user'=>$r,'last_activity'=>time(),'csrf_token'=>bin2hex(random_bytes(32))];
            ok(200,'Login successful',['user'=>$r,'csrf_token'=>$_SESSION['csrf_token']]);
        case 'list':
            auth(); $e=[];$where=[];$args=[];
            foreach(['status','animal_type','search'] as $k)if(isset($_GET[$k])){
                $v=textField($_GET,$k,$k==='search'?255:100,$e);
                if($k==='status'&&!isset($e[$k])&&!in_array($v,STATES,true)) $e[$k]='Invalid status';
                if(!isset($e[$k])){
                    if($k==='search'){$where[]='(report_id LIKE ? OR reporter_name LIKE ? OR specific_location LIKE ? OR description LIKE ?)';array_push($args,...array_fill(0,4,'%'.$v.'%'));}
                    else {$where[]="$k=?";$args[]=$v;}
                }
            }
            foreach(['page'=>1,'limit'=>10] as $k=>$default){$val=$_GET[$k]??(string)$default;if(!is_string($val)||!preg_match('/^[1-9][0-9]{0,6}$/D',$val)||($k==='limit'&&(int)$val>50))$e[$k]="$k must be a positive integer".($k==='limit'?' up to 50':'');else $$k=(int)$val;}
            invalid($e);$w=$where?' WHERE '.implode(' AND ',$where):'';
            $n=(int)one('SELECT COUNT(*) AS n FROM reports'.$w,$args)['n'];$offset=($page-1)*$limit;
            $data=rows('SELECT id,report_id,animal_type,animal_condition,building_area,specific_location,status,submitted_at FROM reports'.$w." ORDER BY submitted_at DESC,id DESC LIMIT $limit OFFSET $offset",$args);
            ok(200,'Reports retrieved successfully',$data,['pagination'=>['page'=>$page,'limit'=>$limit,'total_records'=>$n,'total_pages'=>(int)ceil($n/$limit)]]);
        case 'detail':
            auth();$r=findReport((int)$arg);$r['id']=(int)$r['id'];$r['is_archived']=(bool)$r['is_archived'];
            $r['images']=imageRows($r['report_id']); $r['responses']=rows('SELECT * FROM case_responses WHERE report_id=? ORDER BY response_at,id',[$r['report_id']]);
            ok(200,'Report retrieved successfully',$r);
        case 'status':
            auth(false,true);$b=jsonBody();$e=[];$v=textField($b,'status',20,$e);
            if(!isset($e['status'])&&!in_array($v,STATES,true)) $e['status']='Invalid status';invalid($e);
            $d=tx(function()use($arg,$v){$r=findReport((int)$arg,true);$old=$r['status'];$next=['Pending'=>'Verified','Verified'=>'In Progress','In Progress'=>'Resolved'];if(($next[$old]??null)!==$v||$r['is_archived'])fail(422,'Validation failed',['status'=>"Status cannot change from $old to $v"]);q('UPDATE reports SET status=? WHERE id=?',[$v,(int)$arg]);return ['report_id'=>$r['report_id'],'previous_status'=>$old,'status'=>$v,'updated_at'=>date('Y-m-d H:i:s')];});
            ok(200,'Report status updated successfully',$d);
        case 'response':
            auth(false,true);$b=jsonBody();$e=[];$name=textField($b,'responder_name',150,$e,true,true);$action=textField($b,'action_taken',3000,$e,true,true);$remarks=textField($b,'remarks',3000,$e,false,true);$at=textField($b,'response_at',19,$e);
            if(!isset($e['response_at'])){$dt=DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$at);if(!$dt||$dt->format('Y-m-d H:i:s')!==$at||$dt->getTimestamp()>time())$e['response_at']='Use YYYY-MM-DD HH:MM:SS, not in the future (Philippine time)';}invalid($e);
            $data=tx(function()use($arg,$name,$action,$remarks,$at){$r=findReport((int)$arg,true);$stmt=q('INSERT INTO case_responses (report_id,responder_name,action_taken,remarks,response_at) VALUES (?,?,?,?,?)',[$r['report_id'],$name,$action,$remarks,$at]);return one('SELECT * FROM case_responses WHERE id=?',[(int)$stmt->insert_id]);});
            ok(201,'Response recorded successfully',$data);
        case 'edit':
            auth(false,true);$v=reportFields(jsonBody(),false);$data=tx(function()use($arg,$v){$r=findReport((int)$arg,true);q('UPDATE reports SET animal_type=?,animal_condition=?,description=?,building_area=?,specific_location=?,coordinates=? WHERE id=?',[...array_values($v),(int)$arg]);return ['report_id'=>$r['report_id'],'tracking_code'=>$r['report_id'],'status'=>$r['status'],'updated_at'=>date('Y-m-d H:i:s')];});
            ok(200,'Report updated successfully',$data);
        case 'delete':
            auth(true,true);$paths=tx(function()use($arg){$r=findReport((int)$arg,true);$code=$r['report_id'];
                // Retain original project's protection for resolved/archived reports and response history.
                if($r['status']==='Resolved'||$r['is_archived']||one('SELECT id FROM case_responses WHERE report_id=? LIMIT 1',[$code]))fail(422,'Report cannot be deleted',['report_id'=>'Resolved, archived, or responded-to reports are protected']);
                $paths=array_column(imageRows($code),'image_path');$paths[]=$r['image_path'];q('DELETE FROM reports WHERE id=?',[(int)$arg]);return array_unique($paths);});foreach($paths as $p)safeUnlink($p);out(204);
        case 'logout':
            auth(false,true);endSession();ok(200,'Logout successful');
    }
} catch(Throwable $e) {error_log('Campus Animal Care REST API: '.$e->getMessage());fail(500,'Internal server error');}
