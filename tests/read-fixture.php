<?php

declare(strict_types=1);

require dirname(__DIR__).'/bootstrap/app.php';

use App\Repositories\ReadRepository;
use App\Support\ReadCrypto;

$repo=new ReadRepository();
$ident=bin2hex(random_bytes(5));
$result=[];
foreach (['public','private'] as $visibility) {
    $slug='read-ci-'.$visibility.'-'.$ident;
    $repo->createWork([
        'slug'=>$slug,
        'title'=>'CI '.$visibility,
        'description'=>'Integration test fixture',
        'genre'=>'Sinov',
        'cover_image'=>'',
        'status'=>'published',
        'visibility'=>$visibility,
    ]);
    $work=$repo->bySlug($slug,true);
    $text=$visibility==='public' ? 'READ_CI_PUBLIC_SECRET_TEXT' : 'READ_CI_PRIVATE_SECRET_TEXT';
    $repo->saveChapter(null,(int)$work['id'],1,'Bob 1',ReadCrypto::encrypt($text),'plain');
    $result[$visibility]=['slug'=>$slug,'content'=>$text];
    if($visibility==='private') {
        $result[$visibility]['code']=$repo->issueCode((int)$work['id']);
    }
}
echo json_encode($result,JSON_THROW_ON_ERROR);
