<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap/app.php';

use App\Core\Database;
use App\Repositories\ReadRepository;
use App\Support\ReadAccess;
use App\Support\ReadCrypto;

function ensure(bool $yes, string $reason): void
{
    if (!$yes) throw new RuntimeException('FAIL: '.$reason);
}

$original=getenv('READ_ENCRYPTION_KEY');
// A public source copy must never include a working encryption key.
putenv('READ_ENCRYPTION_KEY');
$missingKeyRejected=false;
try { ReadCrypto::encrypt('Missing key test'); } catch (RuntimeException $e) { $missingKeyRejected=true; }
ensure($missingKeyRejected,'Missing private encryption key was accepted');
putenv('READ_ENCRYPTION_KEY='.base64_encode(random_bytes(32)));
$plain="Tasodif — sinov bobi\n\nBu matn serverda shifrlanishi kerak.";
$a=ReadCrypto::encrypt($plain);
$b=ReadCrypto::encrypt($plain);
ensure($a!==$b,'AES-GCM needs a fresh nonce per encryption');
ensure(!str_contains($a,'Tasodif'),'Plaintext leaked to ciphertext');
ensure(ReadCrypto::decrypt($a)===$plain,'AES-GCM decrypt roundtrip failed');
$invalid=false;
try { ReadCrypto::decrypt(substr($a,0,-4).'AAAA'); }
catch(RuntimeException $e) { $invalid=true; }
ensure($invalid,'Tampered ciphertext accepted');

$pdo=Database::connection();
$pdo->beginTransaction();
try {
    $repo=new ReadRepository();
    $slug='read-security-'.bin2hex(random_bytes(5));
    $repo->createWork([
        'slug'=>$slug,'title'=>'Sinov asari','description'=>'','genre'=>'',
        'cover_image'=>'','status'=>'published','visibility'=>'public',
    ]);
    $work=$repo->bySlug($slug,true);
    ensure(is_array($work),'Published work missing');
    $workId=(int)$work['id'];
    $repo->saveChapter(null,$workId,1,'I bob',ReadCrypto::encrypt($plain),'markdown');
    $chapters=$repo->chapters($workId);
    ensure(count($chapters)===1,'Chapter not saved');
    $chapter=$repo->chapter((int)$chapters[0]['id'],$workId);
    ensure(ReadCrypto::decrypt($chapter['content_ciphertext'])===$plain,'Chapter not decryptable');

    $ticket=$repo->issueToken($workId);
    ensure(strlen($ticket)===64,'Token not random 256-bit hex');
    $resolved=$repo->redeemToken($ticket);
    ensure(is_array($resolved),'First token redemption failed');
    ensure($repo->redeemToken($ticket)===null,'Single-use token replay accepted');
    ReadAccess::grant($resolved);
    ensure(ReadAccess::granted($repo->find($workId)),'Session grant missing');

    $repo->updateWork($workId,[
        'slug'=>$slug,'title'=>'Sinov asari','description'=>'','genre'=>'',
        'cover_image'=>'','status'=>'published','visibility'=>'private',
    ]);
    ensure(!ReadAccess::granted($repo->find($workId)),'Revision failed to revoke prior session');
    $_SERVER['REMOTE_ADDR']='127.0.0.1';
    $_SERVER['HTTP_USER_AGENT']='Mozilla/5.0 (Linux; Android 16)';
    $code=$repo->issueCode($workId);
    ensure(!$repo->redeemCode($workId,'WRONG'),'Wrong private code accepted');
    ensure($repo->redeemCode($workId,$code),'Valid private code denied');
    ensure(!$repo->redeemCode($workId,$code),'Private code reuse accepted');
    $privateTicket=$repo->issueToken($workId);
    $_SERVER['HTTP_USER_AGENT']='Mozilla/5.0 (X11; Linux x86_64)';
    ensure($repo->redeemToken($privateTicket)===null,'Desktop opened private ticket');
    $_SERVER['HTTP_USER_AGENT']='Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X)';
    ensure($repo->redeemToken($privateTicket)!==null,'Mobile private ticket denied');
    $revokedTicket=$repo->issueToken($workId);
    $repo->revokeCodes($workId);
    ensure($repo->redeemToken($revokedTicket)===null,'Revoked ticket accepted');

    $pdo->rollBack();
    echo "READ SECURITY OK — encryption, ticket replay, mobile private codes, session revocation\n";
} catch(Throwable $e) {
    if($pdo->inTransaction()) $pdo->rollBack();
    throw $e;
} finally {
    putenv($original === false ? 'READ_ENCRYPTION_KEY' : 'READ_ENCRYPTION_KEY='.$original);
}
