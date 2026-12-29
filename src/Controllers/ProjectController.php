<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Repositories\ProjectRepository;
use App\Support\ProjectCaseStudies;

final class ProjectController
{
    public function index(): void
    {
        View::render('public/projects/index', [
            'title' => 'Loyihalar - Davlatbek Norqobulov',
            'description' => 'Dasturlar, loyihalar va ularning texnik tafsilotlari.',
            'canonical' => \absolute_url('/projects'),
            'projects' => (new ProjectRepository())->published(),
        ]);
    }

    public function show(string $slug): void
    {
        $project = (new ProjectRepository())->publishedBySlug($slug);
        if (!$project) {
            http_response_code(404);
            View::render('public/404', ['title' => 'Loyiha topilmadi']);
            return;
        }

        View::render('public/project', [
            'title' => $project['title'] . ' - Case Study | Davlatbek Norqobulov',
            'description' => $project['tagline'] ?: $project['description'],
            'canonical' => \absolute_url('/project/' . $project['slug']),
            'project' => $project,
            'caseStudy' => ProjectCaseStudies::for($project),
            'ogType' => 'article',
        ]);
    }
}
