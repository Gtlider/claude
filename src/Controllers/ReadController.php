<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\View;
use App\Repositories\ReadRepository;
use App\Support\ReadAccess;
use App\Support\ReadCrypto;
use App\Support\ContentRenderer;
use RuntimeException;

final class ReadController
{
    private ReadRepository $repo;

    public function __construct()
    {
        $this->repo=new ReadRepository();
    }

    public function index(): void
    {
        // Optional alternate form: /read?uid=...
        $uid=$_GET['uid']??'';
        if (is_string($uid) && $uid!=='') { $this->token($uid); return; }
        View::render('public/read/index', [
            'title'=>'Asarlar — Read',
            'description'=>'Romanlar, qissalar va katta hajmdagi asarlar.',
            'canonical'=>\absolute_url('/read'),
            'works'=>$this->repo->published(),
            'readError'=>\App\Core\Session::flash('read_error'),
        ]);
    }

    public function open(): void
    {
        Csrf::verify();
        ReadAccess::headers();
        $slug=(string)($_POST['slug']??'');
        $work=$this->repo->bySlug($slug,true);
        if (!$work) \abort_response(404,'Asar topilmadi.');
        $id=(int)$work['id'];
        $now=time();
        $requests=$_SESSION['read_open_limit'][$id]??['window'=>$now,'count'=>0];
        if ((int)$requests['window']<$now-60) $requests=['window'=>$now,'count'=>0];
        if ((int)$requests['count']>=20) {
            http_response_code(429);
            \App\Core\Session::flash('read_error','Juda ko‘p urinish. Keyinroq qayta urinib ko‘ring.');
            \redirect('/read');
        }
        $_SESSION['read_open_limit'][$id]=['window'=>$requests['window'],'count'=>(int)$requests['count']+1];
        if ($work['visibility']==='private') {
            if (!ReadAccess::isMobile()) {
                \App\Core\Session::flash('read_error','Private asarlar faqat Android va iOS qurilmalarida ochiladi.');
                \redirect('/read');
            }
            $code=strtoupper(trim((string)($_POST['code']??'')));
            if (!$this->repo->redeemCode($id,$code)) {
                \App\Core\Session::flash('read_error','Bir martalik kod noto‘g‘ri, eskirgan yoki allaqachon ishlatilgan.');
                \redirect('/read');
            }
        }
        $token=$this->repo->issueToken($id);
        \redirect('/read/uid='.$token);
    }

    public function token(string $token): void
    {
        ReadAccess::headers();
        $work=$this->repo->redeemToken($token);
        if (!$work) {
            http_response_code(403);
            View::render('public/read/denied', [
                'title'=>'Havola yaroqsiz',
                'message'=>'Bu havola eskirgan, allaqachon ishlatilgan yoki ushbu qurilma uchun yopiq.',
                'disableComments'=>true,
            ]);
            return;
        }
        ReadAccess::grant($work);
        \redirect('/read/'.$work['slug']);
    }

    public function show(string $slug): void
    {
        ReadAccess::headers();
        $work=$this->repo->bySlug($slug,true);
        if (!$work) {
            http_response_code(404);
            View::render('public/404',['title'=>'Asar topilmadi','disableComments'=>true]);
            return;
        }
        if (!ReadAccess::granted($work)) {
            http_response_code(403);
            View::render('public/read/denied',[
                'title'=>'Ruxsat kerak',
                'message'=>$work['visibility']==='private' && !ReadAccess::isMobile()
                    ? 'Private asarni kompyuterda o‘qish cheklangan.'
                    : 'O‘qish uchun /read katalogidan bir martalik ruxsat oling.',
                'disableComments'=>true,
            ]);
            return;
        }
        $chapters=$this->repo->chapters((int)$work['id']);
        $requested=filter_var($_GET['chapter']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $selected=null;
        foreach ($chapters as $chapter) {
            if ((int)$chapter['id']===($requested ?: (int)($chapters[0]['id']??0))) {
                $selected=$this->repo->chapter((int)$chapter['id'],(int)$work['id']);
                break;
            }
        }
        $contentHtml='';
        if ($selected) {
            try {
                $contentHtml=ContentRenderer::render(
                    ReadCrypto::decrypt((string)$selected['content_ciphertext']),
                    (string)$selected['content_format']
                );
            } catch (RuntimeException $e) {
                http_response_code(503);
                View::render('public/read/denied',[
                    'title'=>'Matn ochilmadi',
                    'message'=>'Serverning shifrlash kalitini tekshirish kerak. Administratorga xabar bering.',
                    'disableComments'=>true,
                ]);
                return;
            }
        }
        View::render('public/read/show',[
            'title'=>$work['title'].' — O‘qish',
            'description'=>$work['description'],
            'canonical'=>\absolute_url('/read/'.$work['slug']),
            'work'=>$work,
            'chapters'=>$chapters,
            'selected'=>$selected,
            'contentHtml'=>$contentHtml,
            'disableComments'=>true,
        ]);
    }
}
