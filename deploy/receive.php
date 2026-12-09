<?php
declare(strict_types=1);
/** Fixed-command SSH receiver. Install outside the document root; never expose over HTTP. */
if (PHP_SAPI !== 'cli') exit(1);
umask(0027);
$root='/www/htdocs/w021f859/mlt-maschinen.de';
$command=getenv('SSH_ORIGINAL_COMMAND') ?: implode(' ',array_slice($argv,1,3));
if(!preg_match('/^deploy ([a-f0-9]{40}) ([a-f0-9]{64})$/D',$command,$match)){
    fwrite(STDERR,"Only an authenticated deployment command is accepted.\n");exit(1);
}
[, $sha, $digest]=$match;
$lock=fopen($root.'/shared/deploy.lock','c');
if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){fwrite(STDERR,"Another deployment is in progress.\n");exit(1);}
$incoming=$root.'/incoming/'.$sha.'-'.bin2hex(random_bytes(5));mkdir($incoming,0700,true);
$archive=$incoming.'/release.tar.gz';$file=fopen($archive,'xb');
$input=isset($argv[4])?fopen($argv[4],'rb'):STDIN;
if(!$input||!$file)throw new RuntimeException('Cannot open deployment stream');
$bytes=stream_copy_to_stream($input,$file,100*1024*1024+1);fclose($file);
if($bytes>100*1024*1024||!hash_equals($digest,hash_file('sha256',$archive)))throw new RuntimeException('Archive checksum or size rejected');
$old=is_link($root.'/current')?readlink($root.'/current'):null;
$release=$root.'/releases/'.$sha;
$switched=false;
$run=static function(array $args):string{
    $pipes=[];$process=proc_open($args,[0=>['file','/dev/null','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
    if(!is_resource($process))throw new RuntimeException('Process could not start');
    $stdout=stream_get_contents($pipes[1]);$stderr=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
    if(proc_close($process)!==0)throw new RuntimeException('Deployment check failed: '.mb_substr($stdout.$stderr,0,1800));
    return $stdout;
};
try{
    if(is_dir($release)&&$old===$release&&trim((string)@file_get_contents($release.'/RELEASE'))===$sha){
        $context=stream_context_create(['http'=>['timeout'=>15],'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true]]);
        $health=json_decode((string)file_get_contents('https://mlt-maschinen.de/healthz?release='.$sha,false,$context),true);
        if(($health['status']??null)==='ok'&&($health['release']??null)===$sha){echo "Release already active and healthy: ".$sha."\n";return;}
        throw new RuntimeException('Existing release is not healthy');
    }
    if(is_dir($release))throw new RuntimeException('Release already exists; use a new commit');
    $files=explode("\n",trim($run(['tar','-tzf',$archive])));
    $allowed=['app','views','public','database','seed','licenses','cli.php','config.example.php','README.md'];
    foreach($files as $name){
        $name=rtrim($name,'/');$parts=explode('/',$name);
        if($name===''||str_starts_with($name,'/')||str_contains($name,'\\')||in_array('..',$parts,true)||!in_array($parts[0],$allowed,true)||in_array('.env.php',$parts,true)||in_array('.git',$parts,true))throw new RuntimeException('Archive path rejected');
    }
    // Reject links, devices and other special entries before extraction.
    $tar=new PharData($archive);
    foreach(new RecursiveIteratorIterator($tar) as $entry){if($entry->isLink()||(!$entry->isFile()&&!$entry->isDir()))throw new RuntimeException('Special archive entry rejected');}
    mkdir($release,0750,true);
    $run(['tar','--no-same-owner','--no-same-permissions','-xzf',$archive,'-C',$release]);
    chmod($root.'/releases',0755);chmod($root.'/shared',0755);chmod($release,0755);
    foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($release,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::SELF_FIRST) as $entry){chmod($entry->getPathname(),$entry->isDir()?0755:0644);}
    if(!is_file($release.'/public/index.php')||!is_file($release.'/app/bootstrap.php'))throw new RuntimeException('Incomplete release');
    symlink($root.'/shared/config.php',$release.'/.env.php');
    symlink($root.'/shared/previous',$release.'/public/previous');
    file_put_contents($release.'/RELEASE',$sha."\n");
    $database=$root.'/shared/storage/catalog.sqlite';
    $backup=$root.'/shared/backups/'.gmdate('Y-m-d_H-i-s').'-'.$sha.'.sqlite';
    $pdo=new PDO('sqlite:'.$database,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    if($pdo->query('PRAGMA integrity_check')->fetchColumn()!=='ok')throw new RuntimeException('Database integrity failed before deployment');
    $pdo->exec('VACUUM INTO '.$pdo->quote($backup));$pdo=null;
    $run(['/usr/bin/php83',$release.'/cli.php','migrate']);
    $check=$run(['/usr/bin/php83',$release.'/cli.php','check']);
    if(!str_contains($check,'Database integrity: ok'))throw new RuntimeException('Runtime validation failed');
    $next=$root.'/current-next-'.bin2hex(random_bytes(5));symlink($release,$next);
    if(!rename($next,$root.'/current'))throw new RuntimeException('Atomic activation failed');
    $switched=true;
    if($old!==null){
        $healthy=false;
        for($attempt=0;$attempt<5;$attempt++){
            $context=stream_context_create(['http'=>['timeout'=>15,'ignore_errors'=>true],'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true]]);
            $response=@file_get_contents('https://mlt-maschinen.de/healthz?release='.$sha,false,$context);
            $health=json_decode($response?:'',true);
            if(($health['status']??null)==='ok'&&($health['release']??null)===$sha){$healthy=true;break;}
            if($attempt<4)sleep(2);
        }
        if(!$healthy)throw new RuntimeException('Public health check failed');
    }
    file_put_contents($root.'/shared/deployments.jsonl',json_encode(['at'=>gmdate('c'),'release'=>$sha,'previous'=>$old,'result'=>'success','initial'=>$old===null],JSON_UNESCAPED_SLASHES)."\n",FILE_APPEND|LOCK_EX);
    echo "Release ready: ".$sha."\n".($old===null?"Initial release staged; domain switch is a separate hosting step.\n":"Public health check passed.\n");
}catch(Throwable $error){
    if($switched&&$old!==null){$rollback=$root.'/rollback-'.bin2hex(random_bytes(5));symlink($old,$rollback);rename($rollback,$root.'/current');}
    file_put_contents($root.'/shared/deployments.jsonl',json_encode(['at'=>gmdate('c'),'release'=>$sha,'result'=>'failed','reason'=>$error->getMessage()],JSON_UNESCAPED_SLASHES)."\n",FILE_APPEND|LOCK_EX);
    fwrite(STDERR,$error->getMessage()."\n");exit(1);
}finally{flock($lock,LOCK_UN);fclose($lock);}
