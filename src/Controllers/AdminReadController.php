<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\View;
use App\Repositories\ReadRepository;
use App\Support\ReadCrypto;
use PDOException;
use RuntimeException;

final class AdminReadController
{
    private ReadRepository $repo;

    public function __construct()
    {
        Auth::require();
        $this->repo = new ReadRepository();
    }

    public function index(): void
    {
        $generated = $_SESSION['read_generated'] ?? null;
        unset($_SESSION['read_generated']);
        View::render('admin/read/index', [
            'title'=>'Asarlar / Read',
            'works'=>$this->repo->all(),
            'generated'=>$generated,
        ], 'admin');
    }

    public function create(): void
    {
        $this->workForm(null, []);
    }

    public function edit(): void
    {
        $work=$this->repo->find(Request::int('id'));
        if (!$work) \abort_response(404, 'Asar topilmadi.');
        $this->workForm($work, []);
    }

    private function workForm(?array $work, array $errors): void
    {
        View::render('admin/read/form', [
            'title'=>$work ? 'Asarni tahrirlash' : 'Yangi asar',
            'work'=>$work,
            'errors'=>$errors,
        ], 'admin');
    }

    private function workData(?int $id=null): array
    {
        $title=trim((string)($_POST['title']??''));
        $slug=\slugify(trim((string)($_POST['slug']??'')) ?: $title);
        $status=(string)($_POST['status']??'draft');
        $visibility=(string)($_POST['visibility']??'public');
        $cover=\safe_url((string)($_POST['cover_image']??''));
        $data=[
            'slug'=>$slug,
            'title'=>$title,
            'description'=>trim((string)($_POST['description']??'')),
            'genre'=>trim((string)($_POST['genre']??'')),
            'cover_image'=>$cover,
            'status'=>$status,
            'visibility'=>$visibility,
        ];
        $errors=[];
        if ($title==='') $errors[]='Asar nomi majburiy.';
        if ($this->repo->slugExists($slug,$id)) $errors[]='Bunday slug mavjud.';
        if (!in_array($status,['draft','published'],true)) $errors[]='Status noto‘g‘ri.';
        if (!in_array($visibility,['public','private'],true)) $errors[]='Visibility noto‘g‘ri.';
        if (trim((string)($_POST['cover_image']??''))!=='' && $cover==='') $errors[]='Muqova manzili noto‘g‘ri.';
        return [$data,$errors];
    }

    public function store(): void
    {
        Csrf::verify();
        [$data,$errors]=$this->workData();
        if ($errors) { $this->workForm($data,$errors); return; }
        $this->repo->createWork($data);
        \admin_redirect('/admin/read');
    }

    public function update(): void
    {
        Csrf::verify();
        $id=Request::int('id');
        if (!$this->repo->find($id)) \abort_response(404,'Asar topilmadi.');
        [$data,$errors]=$this->workData($id);
        if ($errors) { $this->workForm($data+['id'=>$id],$errors); return; }
        $this->repo->updateWork($id,$data);
        \admin_redirect('/admin/read');
    }

    public function delete(): void
    {
        Csrf::verify();
        $id=Request::int('id');
        $this->repo->deleteWork($id);
        \admin_redirect('/admin/read');
    }

    public function chapters(): void
    {
        $work=$this->repo->find(Request::int('work_id'));
        if (!$work) \abort_response(404, 'Asar topilmadi.');
        View::render('admin/read/chapters', [
            'title'=>'Boblar: '.$work['title'],
            'work'=>$work,
            'chapters'=>$this->repo->chapters((int)$work['id']),
        ],'admin');
    }

    public function createChapter(): void
    {
        $work=$this->repo->find(Request::int('work_id'));
        if (!$work) \abort_response(404, 'Asar topilmadi.');
        $chapters=$this->repo->chapters((int)$work['id']);
        $number=count($chapters)+1;
        $this->chapterForm($work,['chapter_no'=>$number,'content_format'=>'markdown'],[]);
    }

    public function editChapter(): void
    {
        $chapter=$this->repo->chapter(Request::int('id'));
        if (!$chapter) \abort_response(404,'Bob topilmadi.');
        $work=$this->repo->find((int)$chapter['work_id']);
        if (!$work) \abort_response(404, 'Asar topilmadi.');
        $errors=[];
        try {
            $chapter['content']=ReadCrypto::decrypt((string)$chapter['content_ciphertext']);
        } catch (RuntimeException $e) {
            $errors[]=$e->getMessage();
            $chapter['content']='';
        }
        $this->chapterForm($work,$chapter,$errors);
    }

    private function chapterForm(array $work, array $chapter, array $errors): void
    {
        View::render('admin/read/chapter-form', [
            'title'=>'Bob muharriri','work'=>$work,'chapter'=>$chapter,'errors'=>$errors,
        ],'admin');
    }

    private function chapterData(): array
    {
        $title=trim((string)($_POST['title']??''));
        $number=(int)($_POST['chapter_no']??0);
        $content=(string)($_POST['content']??'');
        $format=(string)($_POST['content_format']??'markdown');
        $errors=[];
        if ($title==='') $errors[]='Bob nomini kiriting.';
        if ($number<1 || $number>10000) $errors[]='Bob tartib raqami 1 dan 10000 gacha bo‘lsin.';
        if (trim($content)==='') $errors[]='Bob matnini kiriting.';
        if (!in_array($format,['markdown','plain'],true)) $errors[]='Noto‘g‘ri format.';
        return [['title'=>$title,'chapter_no'=>$number,'content'=>$content,'content_format'=>$format],$errors];
    }

    private function saveChapter(?int $id): void
    {
        Csrf::verify();
        $workId=Request::int('work_id');
        $work=$this->repo->find($workId);
        if (!$work) \abort_response(404,'Asar topilmadi.');
        if ($id!==null) {
            $existing=$this->repo->chapter($id,$workId);
            if (!$existing) \abort_response(404,'Bob topilmadi.');
        }
        [$data,$errors]=$this->chapterData();
        if (!$errors) {
            try {
                $cipher=ReadCrypto::encrypt($data['content']);
                $this->repo->saveChapter($id,$workId,$data['chapter_no'],$data['title'],$cipher,$data['content_format']);
                \admin_redirect('/admin/read/chapters?work_id='.$workId);
            } catch (RuntimeException|PDOException $e) {
                $errors[]=$e instanceof PDOException ? 'Bu bob tartib raqami allaqachon mavjud.' : $e->getMessage();
            }
        }
        $this->chapterForm($work,$data+($id!==null?['id'=>$id]:[]),$errors);
    }

    public function storeChapter(): void { $this->saveChapter(null); }
    public function updateChapter(): void { $this->saveChapter(Request::int('id')); }

    public function deleteChapter(): void
    {
        Csrf::verify();
        $id=Request::int('id');
        $chapter=$this->repo->chapter($id);
        if (!$chapter) \abort_response(404, 'Bob topilmadi.');
        $workId=(int)$chapter['work_id'];
        $this->repo->deleteChapter($id,$workId);
        \admin_redirect('/admin/read/chapters?work_id='.$workId);
    }

    public function newCode(): void
    {
        Csrf::verify();
        $work=$this->repo->find(Request::int('id'));
        if (!$work) \abort_response(404, 'Asar topilmadi.');
        if ($work['visibility']!=='private') \abort_response(400,'Kod faqat private asarlar uchun.');
        $_SESSION['read_generated']=[
            'title'=>$work['title'],
            'code'=>$this->repo->issueCode((int)$work['id']),
            'expires'=>'7 kun',
        ];
        \redirect('/admin/read');
    }

    public function revokeCodes(): void
    {
        Csrf::verify();
        $work=$this->repo->find(Request::int('id'));
        if (!$work) \abort_response(404, 'Asar topilmadi.');
        $this->repo->revokeCodes((int)$work['id']);
        \admin_redirect('/admin/read');
    }
}
