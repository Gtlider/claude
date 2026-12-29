<?php

declare(strict_types=1);

namespace App\Support;

final class ProjectCaseStudies
{
    /** @param array<string,mixed> $project */
    public static function for(array $project): array
    {
        $code = (string) ($project['code'] ?? '');
        $common = [
            'evidence' => 'Based on available portfolio metadata and live demos. Where source is not linked, architecture notes describe the intended design rather than a verified implementation.',
            'repository' => self::repositoryStatus((string) ($project['code_url'] ?? '')),
        ];

        return match ($code) {
            'sync' => $common + [
                'role' => 'Desktop systems project',
                'summary' => [
                    'Domain' => 'File synchronization',
                    'Primary stack' => 'C++, Qt',
                    'Focus' => 'Clean Architecture, deterministic state, UI/domain separation',
                ],
                'sections' => [
                    'Overview' => 'Sync is presented as a Qt desktop synchronization system. The important portfolio signal is not only the UI, but the separation between file state, synchronization decisions, and interface events.',
                    'Problem' => 'A sync tool must make local file changes understandable, repeatable, and recoverable. The UI cannot be the place where domain rules live.',
                    'Constraints' => 'Desktop UX, filesystem edge cases, user-triggered actions, and a need for predictable behavior when files change outside the app.',
                    'Architecture' => 'The case study is modeled around a domain layer for sync decisions, an application layer for orchestration, adapters for filesystem access, and Qt widgets/signals for presentation.',
                    'Technology Decisions' => 'C++ and Qt make sense for a desktop tool that needs native filesystem access, long-running operations, and precise control over state transitions.',
                    'Data Flow' => 'Scan source and target folders, normalize file metadata, compute differences, execute a sync plan, then surface progress and conflicts to the UI.',
                    'Engineering Challenges' => 'The hard part is avoiding hidden coupling between UI events and filesystem mutations. A planned sync operation should be inspectable before execution.',
                    'Security' => 'The design should treat paths as untrusted input, avoid following unsafe traversal patterns, and never delete outside selected roots.',
                    'Performance' => 'Directory scans should be incremental where possible, with expensive work kept off the UI thread.',
                    'Reliability / Failure Handling' => 'A mature implementation needs partial-failure reporting, retryable operations, and clear conflict states rather than silent overwrites.',
                    'Lessons' => 'Desktop systems reward boring boundaries: isolate state decisions first, then let Qt render them.',
                    'What I Would Change Today' => 'Add an explicit dry-run plan view, operation logs, and fixture-based tests for rename/delete/conflict scenarios.',
                ],
            ],
            'quiz-platform' => $common + [
                'role' => 'Interactive quiz prototype',
                'summary' => [
                    'Domain' => 'Quiz and practice scoring',
                    'Primary stack' => 'HTML, JavaScript, JSON',
                    'Focus' => 'Question normalization, shuffled options, instant feedback',
                ],
                'sections' => [
                    'Overview' => 'The live Neon Quiz demo is a browser-based practice test with instant feedback, progress, a timer and a result summary.',
                    'Problem' => 'A practice quiz needs questions that stay readable and feedback that makes incorrect answers useful.',
                    'Constraints' => 'The published demo is static: it loads test.json and has no server-side attempt record.',
                    'Architecture' => 'JavaScript fetches the question bank, normalizes entries, shuffles questions and options, and keeps the active attempt in browser state.',
                    'Technology Decisions' => 'Static HTML, JavaScript and JSON make a practice demo easy to deploy and inspect.',
                    'Data Flow' => 'Load test.json, normalize and select questions, compare a chosen option with the answer in browser memory, update counters, then render the final score.',
                    'Engineering Challenges' => 'Shuffling options while retaining the answer key and showing a clear explanation after mistakes are the main client-side concerns.',
                    'Security' => 'The answer key reaches the browser and scoring runs there. Results are useful for practice, but cannot be trusted for certification or access control.',
                    'Performance' => 'The question bank is one JSON request; question transitions and score updates happen locally.',
                    'Reliability / Failure Handling' => 'The demo shows an error screen when the question bank cannot load or has too few valid entries.',
                    'Lessons' => 'A pleasant quiz interface and trustworthy assessment are different engineering problems.',
                    'What I Would Change Today' => 'For trusted results, move answer keys and scoring to a server, identify attempts, validate payloads, rate-limit submissions and test replay behavior.',
                ],
            ],
            'report-dashboard' => $common + [
                'role' => 'Operational dashboard',
                'summary' => [
                    'Domain' => 'Daily store reporting',
                    'Primary stack' => 'Express, MongoDB, Tailwind',
                    'Focus' => 'Admin workflow, history, Telegram export',
                ],
                'sections' => [
                    'Overview' => 'Report Dashboard collects daily operational reports into one admin-facing workflow.',
                    'Problem' => 'Manual daily reports are easy to lose, duplicate, or send in inconsistent formats.',
                    'Constraints' => 'Non-technical users, repeated daily input, admin-only access, historical lookup, and message export.',
                    'Architecture' => 'The natural structure is a form layer, validation/service layer, reports collection, admin views, and an export adapter for Telegram.',
                    'Technology Decisions' => 'Express is a pragmatic fit for a focused workflow API, MongoDB maps well to evolving report shapes, and Tailwind keeps admin UI iteration fast.',
                    'Data Flow' => 'Submit report, validate required fields, persist report document, render it in history, and optionally send a formatted summary to Telegram.',
                    'Engineering Challenges' => 'The challenge is designing forms that prevent bad data while still being fast for repeated daily use.',
                    'Security' => 'Admin routes should require authentication, reject unexpected fields, and keep export tokens out of client code.',
                    'Performance' => 'The main performance need is quick filtering over recent reports, not heavy frontend animation.',
                    'Reliability / Failure Handling' => 'Telegram export should fail separately from report persistence so the source record is not lost.',
                    'Lessons' => 'Small internal tools become serious when they preserve history and make failure visible.',
                    'What I Would Change Today' => 'Add role-based audit trails, export retry status, and schema validation around report payloads.',
                ],
            ],
            'docx-builder' => $common + [
                'role' => 'Document automation utility',
                'summary' => [
                    'Domain' => 'Academic document generation',
                    'Primary stack' => 'Python, python-docx, JSON',
                    'Focus' => 'Structured input, repeatable formatting',
                ],
                'sections' => [
                    'Overview' => 'DOCX Builder turns structured JSON into formatted academic documents.',
                    'Problem' => 'Manual formatting wastes time and creates inconsistent output across similar documents.',
                    'Constraints' => 'Predictable templates, non-destructive generation, readable input data, and repeatable output.',
                    'Architecture' => 'The clean shape is a parser for JSON input, a validation layer, document section builders, and an output writer.',
                    'Technology Decisions' => 'Python keeps the automation readable, while python-docx provides direct control over paragraphs, runs, tables, and document metadata.',
                    'Data Flow' => 'Read JSON, validate required fields, map semantic sections to DOCX structures, apply styles, then write the final file.',
                    'Engineering Challenges' => 'Document automation is fragile when formatting decisions are scattered. Centralized style helpers matter.',
                    'Security' => 'Generated files should not execute macros, and input paths should be constrained when run as a service.',
                    'Performance' => 'For normal academic documents, clarity beats micro-optimization. Batch generation would need streaming logs and bounded file sizes.',
                    'Reliability / Failure Handling' => 'Validation should fail before writing a partial document, with field-level messages.',
                    'Lessons' => 'Automation gets better when data describes intent instead of visual formatting.',
                    'What I Would Change Today' => 'Add JSON Schema validation, fixture snapshots, and multiple named templates.',
                ],
            ],
            'dualizm' => $common + [
                'role' => 'Portfolio CMS and interactive identity',
                'summary' => [
                    'Domain' => 'Personal portfolio',
                    'Primary stack' => 'PHP, SQLite, Vanilla JS, Canvas, lazy Three.js',
                    'Focus' => 'CMS boundaries, progressive enhancement, day/night identity',
                ],
                'sections' => [
                    'Overview' => 'Dualizm is this site: a PHP and SQLite portfolio engine with public pages, admin editing, comments, analytics, coding demos, gallery media, and an optional galaxy experience.',
                    'Problem' => 'A portfolio should present engineering work clearly without turning into a pile of disconnected demos.',
                    'Constraints' => 'Shared hosting friendliness, no heavy framework requirement, safe public comments, admin-only editing, and visual effects that must not block navigation.',
                    'Architecture' => 'Requests enter a small router, controllers call repositories, SQLite stores CMS data, views render escaped output, and expensive visuals are loaded only after user intent.',
                    'Technology Decisions' => 'PHP and SQLite keep deployment small. Vanilla JS avoids a hydration tax. Three.js remains lazy so the core site stays usable if WebGL fails.',
                    'Data Flow' => 'Admin content is saved through CSRF-protected forms, repositories normalize persistence, public controllers query published records, and views render route-specific metadata.',
                    'Engineering Challenges' => 'The interesting challenge is separating public presentation from CMS internals while keeping the site easy to edit.',
                    'Security' => 'The current codebase uses prepared statements, CSRF on form writes, session regeneration on login, sandboxed coding previews, and plain-text public comments.',
                    'Performance' => 'The hero canvas is progressive, comments load lazily, and the galaxy module is imported on demand.',
                    'Reliability / Failure Handling' => 'Missing routes return a real 404, coding files are served through a checked controller path, and comments default to moderation.',
                    'Lessons' => 'A distinctive site still needs plain engineering hygiene: routes, metadata, validation, and fallback behavior.',
                    'What I Would Change Today' => 'Add automated browser tests, a richer admin flash/toast system, and image resizing for uploaded media.',
                ],
            ],
            default => $common + [
                'role' => 'Engineering project',
                'summary' => [
                    'Year' => (string) ($project['year'] ?? ''),
                    'Stack' => implode(', ', (array) ($project['stack'] ?? [])),
                    'Focus' => (string) ($project['tagline'] ?? ''),
                ],
                'sections' => [
                    'Overview' => (string) ($project['description'] ?? ''),
                    'Problem' => 'This project is retained as part of the engineering portfolio, but detailed source evidence is not linked publicly.',
                    'What I Would Change Today' => 'Publish a concise README, screenshots, and a small architecture note before linking source.',
                ],
            ],
        };
    }

    private static function repositoryStatus(string $codeUrl): array
    {
        $codeUrl = \project_source_url($codeUrl);
        if ($codeUrl === '') {
            return [
                'label' => 'Source not publicly linked',
                'url' => '',
                'note' => 'No fake repository CTA is shown for this project.',
            ];
        }

        return [
            'label' => 'Public source link',
            'url' => $codeUrl,
            'note' => 'External source link is configured in project metadata.',
        ];
    }
}
