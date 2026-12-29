<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;
use App\Repositories\ResumeRepository;

final class AdminResumeController
{
    private ResumeRepository $resume;

    public function __construct()
    {
        Auth::require();
        $this->resume = new ResumeRepository();
    }

    public function edit(): void
    {
        View::render('admin/resume/form', [
            'title' => 'Rezyume boshqaruvi',
            'resume' => $this->resume->get(),
            'errors' => [],
        ], 'admin');
    }

    public function update(): void
    {
        Csrf::verify();
        [$data, $errors] = $this->normalize($_POST);
        if ($errors !== []) {
            View::render('admin/resume/form', [
                'title' => 'Rezyume boshqaruvi',
                'resume' => $data,
                'errors' => $errors,
            ], 'admin');
            return;
        }
        $this->resume->save($data);
        \admin_redirect('/admin/resume');
    }

    /**
     * @param array<string,mixed> $post
     * @return array{0:array<string,mixed>,1:list<string>}
     */
    private function normalize(array $post): array
    {
        $errors = [];
        $data = [
            'published' => isset($post['published']),
            'show_nav' => isset($post['show_nav']),
            'name' => $this->limited($post['name'] ?? '', 120),
            'headline' => $this->limited($post['headline'] ?? '', 180),
            'intro' => $this->limited($post['intro'] ?? '', 3000),
            'contact_label' => $this->limited($post['contact_label'] ?? '', 80),
            'contact_url' => $this->limited($post['contact_url'] ?? '', 400),
            'sections' => [],
        ];
        if ($data['name'] === '' || $data['headline'] === '') {
            $errors[] = 'Ism va asosiy sarlavha majburiy.';
        }
        if ($data['contact_url'] !== '' && \safe_url($data['contact_url']) !== $data['contact_url']) {
            $errors[] = 'Bog‘lanish havolasi xavfsiz URL bo‘lishi kerak.';
        }

        $submitted = $post['sections'] ?? [];
        if (!is_array($submitted)) {
            $submitted = [];
        }
        if (count($submitted) > 20) {
            $errors[] = '20 tadan ortiq bo‘lim kiritib bo‘lmaydi.';
            $submitted = array_slice($submitted, 0, 20);
        }

        $usedIds = [];
        $totalCases = 0;
        foreach ($submitted as $section) {
            if (!is_array($section)) {
                continue;
            }
            $title = $this->limited($section['title'] ?? '', 120);
            if ($title === '' && empty($section['cases'])) {
                continue;
            }
            if ($title === '') {
                $errors[] = 'Har bir bo‘limning nomi bo‘lishi kerak.';
                continue;
            }
            $id = $this->id($section['id'] ?? '', $usedIds);
            $usedIds[$id] = true;
            $entry = [
                'id' => $id,
                'title' => $title,
                'intro' => $this->limited($section['intro'] ?? '', 600),
                'visible' => isset($section['visible']),
                'sort' => $this->order($section['sort'] ?? 0),
                'cases' => [],
            ];
            $cases = $section['cases'] ?? [];
            if (!is_array($cases)) {
                $cases = [];
            }
            $caseIds = [];
            foreach ($cases as $case) {
                if (!is_array($case)) {
                    continue;
                }
                $caseTitle = $this->limited($case['title'] ?? '', 160);
                if ($caseTitle === '' && trim((string) ($case['situation'] ?? '')) === '') {
                    continue;
                }
                if ($caseTitle === '') {
                    $errors[] = $title . ': keys sarlavhasi majburiy.';
                    continue;
                }
                if (++$totalCases > 100) {
                    $errors[] = 'Jami 100 tadan ortiq keys mumkin emas.';
                    break 2;
                }
                $proof = $this->limited($case['proof_url'] ?? '', 400);
                if ($proof !== '' && \safe_url($proof) !== $proof) {
                    $errors[] = $caseTitle . ': dalil havolasi noto‘g‘ri.';
                }
                $caseId = $this->id($case['id'] ?? '', $caseIds);
                $caseIds[$caseId] = true;
                $stage = (string) ($case['stage'] ?? 'theory');
                $entry['cases'][] = [
                    'id' => $caseId,
                    'title' => $caseTitle,
                    'situation' => $this->limited($case['situation'] ?? '', 1200),
                    'approach' => $this->limited($case['approach'] ?? '', 2200),
                    'result' => $this->limited($case['result'] ?? '', 1500),
                    'proof_url' => $proof,
                    'stage' => in_array($stage, ['theory', 'practice', 'proven'], true) ? $stage : 'theory',
                    'visible' => isset($case['visible']),
                    'sort' => $this->order($case['sort'] ?? 0),
                ];
            }
            $data['sections'][] = $entry;
        }

        return [$data, $errors];
    }

    private function limited(mixed $value, int $length): string
    {
        if (!is_scalar($value)) {
            return '';
        }
        $value = trim((string) $value);
        return function_exists('mb_substr') ? mb_substr($value, 0, $length) : substr($value, 0, $length);
    }

    private function order(mixed $value): int
    {
        return max(-10000, min(10000, (int) (is_scalar($value) ? $value : 0)));
    }

    /** @param array<string,bool> $used */
    private function id(mixed $candidate, array $used): string
    {
        $candidate = is_string($candidate) ? $candidate : '';
        if (preg_match('/^[a-z0-9-]{2,40}$/', $candidate) && !isset($used[$candidate])) {
            return $candidate;
        }
        do {
            $candidate = bin2hex(random_bytes(8));
        } while (isset($used[$candidate]));
        return $candidate;
    }
}
