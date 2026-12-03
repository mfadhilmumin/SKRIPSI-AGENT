<?php

// ============================================================
//  PT DILLUNK AI — AiOfficeController (Portable Module)
//  Pemindai proyek Laravel/Web universal yang mendeteksi nama
// proyek secara otomatis dan memetakan perubahan file terbaru
// ke 15 spesialis, Senior QA, serta Teknisi Kantor 3-lantai.
// ============================================================

namespace PtDillunkAi;

class AiOfficeController
{
    public const ACTIVE_WINDOW_SECONDS = 30;

    /**
     * Files from the isolated office module tracked by the maintenance specialist.
     *
     * @var array<int, string>
     */
    private const OFFICE_MAINTENANCE_FILES = [
        'office-3d.blade.php',
        'AiOfficeController.php',
        'routes.php',
    ];

    /**
     * Direktori yang diabaikan agar pemindaian cepat & portabel.
     *
     * @var array<int, string>
     */
    private const IGNORED_PREFIXES = [
        'vendor/',
        'node_modules/',
        '.git/',
        'PT Dillunk AI/',
        'storage/framework/',
        'bootstrap/cache/',
        'public/build/',
        'public/storage/',
        '.idea/',
        '.vscode/',
    ];

    /**
     * Metadata lengkap 15 spesialis (Lantai 1 & Lantai 2 Mezzanine).
     *
     * @var array<string, array{label: string, short: string, action: string, floor: int, zone: string, hex: string}>
     */
    public const SPECIALISTS = [
        'ui_architect' => [
            'label' => 'UI Layout Architect',
            'short' => 'UI Arch',
            'action' => 'Menyusun Layout',
            'floor' => 2,
            'zone' => 'Studio Kreatif',
            'hex' => '#f97316',
        ],
        'css_artist' => [
            'label' => 'CSS & Styling Artist',
            'short' => 'CSS Art',
            'action' => 'Melukis Gaya',
            'floor' => 2,
            'zone' => 'Studio Kreatif',
            'hex' => '#ec4899',
        ],
        'frontend_dev' => [
            'label' => 'Frontend Interactivity Dev',
            'short' => 'FE Dev',
            'action' => 'Mengatur Skrip',
            'floor' => 2,
            'zone' => 'Studio Kreatif',
            'hex' => '#0ea5e9',
        ],
        'media_curator' => [
            'label' => 'Media & Asset Curator',
            'short' => 'Media',
            'action' => 'Mengkurasi Aset',
            'floor' => 2,
            'zone' => 'Galeri Studio',
            'hex' => '#fb7185',
        ],
        'backend_engineer' => [
            'label' => 'Core Controller Engineer',
            'short' => 'Backend',
            'action' => 'Memperbaiki Mesin',
            'floor' => 1,
            'zone' => 'Ruang Server',
            'hex' => '#3b82f6',
        ],
        'model_specialist' => [
            'label' => 'Data Model & ORM Specialist',
            'short' => 'ORM Model',
            'action' => 'Merakit Model',
            'floor' => 1,
            'zone' => 'Ruang Server',
            'hex' => '#06b6d4',
        ],
        'api_integrator' => [
            'label' => 'API & Webhook Integrator',
            'short' => 'API Sync',
            'action' => 'Sinkronisasi API',
            'floor' => 2,
            'zone' => 'Balkon Antena',
            'hex' => '#6366f1',
        ],
        'migration_builder' => [
            'label' => 'Database Migration Builder',
            'short' => 'Migrasi',
            'action' => 'Migrasi Struktur',
            'floor' => 1,
            'zone' => 'Brankas Data',
            'hex' => '#10b981',
        ],
        'storage_keeper' => [
            'label' => 'Database Seeder & Storage Keeper',
            'short' => 'Storage',
            'action' => 'Menyimpan Data',
            'floor' => 1,
            'zone' => 'Brankas Data',
            'hex' => '#22c55e',
        ],
        'system_architect' => [
            'label' => 'System Architect & Router',
            'short' => 'Architect',
            'action' => 'Merancang Alur',
            'floor' => 1,
            'zone' => 'Menara Kontrol',
            'hex' => '#8b5cf6',
        ],
        'security_guard' => [
            'label' => 'Auth & Security Guard',
            'short' => 'Security',
            'action' => 'Mengamankan Akses',
            'floor' => 1,
            'zone' => 'Pos Keamanan',
            'hex' => '#ef4444',
        ],
        'devops_manager' => [
            'label' => 'DevOps & Environment Manager',
            'short' => 'DevOps',
            'action' => 'Mengatur Env',
            'floor' => 1,
            'zone' => 'Panel Generator',
            'hex' => '#f59e0b',
        ],
        'qa_tester' => [
            'label' => 'QA & Automated Tester',
            'short' => 'QA Test',
            'action' => 'Menguji Sistem',
            'floor' => 2,
            'zone' => 'Lab QA',
            'hex' => '#eab308',
        ],
        'bug_hunter' => [
            'label' => 'Bug Hunter & Log Medic',
            'short' => 'Bug Medic',
            'action' => 'Memadamkan Bug',
            'floor' => 2,
            'zone' => 'Stasiun Darurat',
            'hex' => '#f43f5e',
        ],
        'docs_writer' => [
            'label' => 'Technical Writer & Docs Keeper',
            'short' => 'Docs',
            'action' => 'Menulis Dokumen',
            'floor' => 2,
            'zone' => 'Perpustakaan',
            'hex' => '#14b8a6',
        ],
    ];

    /**
     * Deteksi nama proyek secara portabel dari config('app.name') atau folder root.
     *
     * @return array{project_name: string, project_folder: string, app_name: string}
     */
    public function detectProjectInfo(): array
    {
        $folder = basename(base_path()) ?: 'Laravel App';
        $appName = '';

        if (function_exists('config')) {
            $appName = trim((string) config('app.name', ''));
        }

        // Gunakan config('app.name') bila sudah dikustomisasi (bukan default "Laravel")
        $projectName = ($appName !== '' && strcasecmp($appName, 'Laravel') !== 0)
            ? $appName
            : $folder;

        return [
            'project_name' => $projectName,
            'project_folder' => $folder,
            'app_name' => $appName !== '' ? $appName : $folder,
        ];
    }

    /**
     * Pindai seluruh proyek secara rekursif (abaikan vendor, node_modules, dan .git),
     * serta pantau log Laravel dan perubahan pada modul kantor.
     *
     * @return array<string, mixed>
     */
    public function status(): array
    {
        clearstatcache(true);

        $now = time();
        $rootPath = realpath(base_path()) ?: base_path();
        $root = rtrim(str_replace('\\', '/', $rootPath), '/');
        $projectInfo = $this->detectProjectInfo();

        $entries = [];
        $seenPaths = [];

        $dirIterator = new \RecursiveDirectoryIterator(
            $rootPath,
            \RecursiveDirectoryIterator::SKIP_DOTS
        );

        $filterIterator = new \RecursiveCallbackFilterIterator(
            $dirIterator,
            function (\SplFileInfo $current) use ($root): bool {
                $name = $current->getFilename();
                $full = str_replace('\\', '/', $current->getPathname());
                $rel = ltrim(substr($full, strlen($root)), '/');

                if ($current->isDir()) {
                    $dirRel = rtrim($rel, '/').'/';
                    foreach (self::IGNORED_PREFIXES as $prefix) {
                        if (str_starts_with($dirRel, $prefix)) {
                            return false;
                        }
                    }

                    // Abaikan folder symlink agar tidak menduplikasi storage/app/public
                    if ($current->isLink()) {
                        return false;
                    }

                    return true;
                }

                // File dot sistem yang diabaikan (kecuali .env dan .agent)
                if (in_array($name, ['.gitignore', '.gitattributes', '.DS_Store', '.editorconfig'], true)) {
                    return false;
                }

                return true;
            }
        );

        $iterator = new \RecursiveIteratorIterator(
            $filterIterator,
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($iterator as $file) {
            /** @var \SplFileInfo $file */
            if (! $file->isFile() || $file->isLink()) {
                continue;
            }

            $realPath = $file->getRealPath() ?: $file->getPathname();
            $normalizedFull = str_replace('\\', '/', $realPath);
            $relPath = ltrim(str_replace($root, '', $normalizedFull), '/');

            if ($this->isIgnoredPath($relPath)) {
                continue;
            }

            // laravel.log ditangani khusus oleh inspectLaravelLog()
            if ($relPath === 'storage/logs/laravel.log') {
                continue;
            }

            $entry = $this->buildFileEntry($realPath, $relPath, $now);
            if ($entry !== null && ! isset($seenPaths[$entry['path']])) {
                $seenPaths[$entry['path']] = true;
                $entries[] = $entry;
            }
        }

        // Pantau storage/logs/laravel.log untuk spesialis bug_hunter
        $laravelLog = $this->inspectLaravelLog($now, $root);
        $officeMaintenanceFiles = $this->inspectOfficeMaintenance($now, $root);
        $gitSync = $this->inspectGitSync($now, $root);
        if ($laravelLog['exists']) {
            $logAge = max(0, $now - (int) $laravelLog['modified']);
            $meta = self::SPECIALISTS['bug_hunter'];
            $entries[] = [
                'path' => 'storage/logs/laravel.log',
                'filename' => 'laravel.log',
                'modified' => (int) $laravelLog['modified'],
                'age_seconds' => $logAge,
                'size' => (int) $laravelLog['size'],
                'delta_bytes' => (int) $laravelLog['delta_bytes'],
                'role' => 'bug_hunter',
                'role_label' => $meta['label'],
                'action' => $meta['action'],
                'floor' => $meta['floor'],
                'active' => (bool) $laravelLog['active'],
            ];
        }

        usort($entries, fn (array $a, array $b) => $b['modified'] <=> $a['modified']);

        // Perubahan file dalam 30 detik terakhir
        $recent = array_values(array_filter(
            $entries,
            function (array $entry): bool {
                if ($entry['role'] === 'bug_hunter') {
                    return ! empty($entry['active']) && $entry['age_seconds'] <= self::ACTIVE_WINDOW_SECONDS;
                }

                return $entry['age_seconds'] <= self::ACTIVE_WINDOW_SECONDS;
            }
        ));
        $auditActive = count($recent) >= 8;
        foreach ($recent as $entry) {
            $path = strtolower(str_replace('\\', '/', (string) $entry['path']));
            if (str_starts_with($path, 'tests/') || basename($path) === 'agents.md') {
                $auditActive = true;
                break;
            }
        }

        // Petakan file terbaru per spesialis (15 peran)
        $activeRoles = [];
        foreach (array_keys(self::SPECIALISTS) as $roleKey) {
            $activeRoles[$roleKey] = null;
        }
        foreach ($recent as $entry) {
            $roleKey = $entry['role'];
            if (array_key_exists($roleKey, $activeRoles) && $activeRoles[$roleKey] === null) {
                $activeRoles[$roleKey] = $entry;
            }
        }

        return [
            'now' => $now,
            'window_seconds' => self::ACTIVE_WINDOW_SECONDS,
            'project_name' => $projectInfo['project_name'],
            'project_folder' => $projectInfo['project_folder'],
            'app_name' => $projectInfo['app_name'],
            'recent' => array_slice($recent, 0, 40),
            'latest_files' => array_slice($entries, 0, 20),
            'active_roles' => $activeRoles,
            'laravel_log' => $laravelLog,
            'specialists' => self::SPECIALISTS,
            'office_maintenance' => $officeMaintenanceFiles !== [],
            'office_maintenance_files' => $officeMaintenanceFiles,
            'audit_active' => $auditActive,
            'git_sync_active' => $gitSync['active'],
            'git_sync_message' => $gitSync['message'],
            'git_sync_modified' => $gitSync['modified'],
        ];
    }

    /**
     * Detect recent commits or pushes from Git's local metadata.
     *
     * @return array{active: bool, message: string, modified: int}
     */
    private function inspectGitSync(int $now, string $root): array
    {
        $gitDirectory = $root.'/.git';
        if (! is_dir($gitDirectory)) {
            return ['active' => false, 'message' => '', 'modified' => 0];
        }

        $commitMessagePath = $gitDirectory.'/COMMIT_EDITMSG';
        $headLogPath = $gitDirectory.'/logs/HEAD';
        $paths = [$commitMessagePath, $headLogPath];
        $branchDirectory = $gitDirectory.'/refs/heads';
        if (is_dir($branchDirectory)) {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($branchDirectory, \FilesystemIterator::SKIP_DOTS)
            );
            foreach ($iterator as $file) {
                if ($file->isFile() && ! $file->isLink()) {
                    $paths[] = $file->getPathname();
                }
            }
        }

        $latestModified = 0;
        foreach ($paths as $path) {
            if (! is_file($path) || is_link($path)) {
                continue;
            }

            clearstatcache(true, $path);
            $modified = @filemtime($path);
            if ($modified !== false && $modified > $latestModified) {
                $latestModified = $modified;
            }
        }

        $active = $latestModified > 0 && ($now - $latestModified) <= self::ACTIVE_WINDOW_SECONDS;
        $message = '';
        if (is_file($commitMessagePath) && ! is_link($commitMessagePath)) {
            $message = trim((string) @file_get_contents($commitMessagePath));
        }
        if ($message === '' && is_file($headLogPath) && ! is_link($headLogPath)) {
            $log = trim((string) @file_get_contents($headLogPath));
            $lines = preg_split('/\R/', $log);
            $lastLine = is_array($lines) ? (string) end($lines) : '';
            if (preg_match('/\\s(?:commit|commit \\(initial\\)):\\s*(.+)$/', $lastLine, $matches) === 1) {
                $message = trim($matches[1]);
            }
        }

        return [
            'active' => $active,
            'message' => strtok($message, "\r\n") ?: '',
            'modified' => $latestModified,
        ];
    }

    /**
     * Pantau hanya file sumber yang membentuk modul kantor terisolasi.
     *
     * @return array<int, array{path: string, filename: string, modified: int, age_seconds: int, area: string, floor: int}>
     */
    private function inspectOfficeMaintenance(int $now, string $root): array
    {
        $officeDirectory = $root.'/PT Dillunk AI';
        $recentFiles = [];

        foreach (self::OFFICE_MAINTENANCE_FILES as $filename) {
            $fullPath = $officeDirectory.'/'.$filename;
            if (! is_file($fullPath) || is_link($fullPath)) {
                continue;
            }

            clearstatcache(true, $fullPath);
            $modified = @filemtime($fullPath);
            if ($modified === false) {
                continue;
            }

            $age = max(0, $now - $modified);
            if ($age > self::ACTIVE_WINDOW_SECONDS) {
                continue;
            }

            [$area, $floor] = $this->classifyOfficeArea($filename);
            $recentFiles[] = [
                'path' => 'PT Dillunk AI/'.$filename,
                'filename' => $filename,
                'modified' => (int) $modified,
                'age_seconds' => $age,
                'area' => $area,
                'floor' => $floor,
            ];
        }

        usort($recentFiles, fn (array $a, array $b) => $b['modified'] <=> $a['modified']);

        return $recentFiles;
    }

    /**
     * Infer a renovation target from descriptive file names when possible.
     *
     * @return array{0: string, 1: int}
     */
    private function classifyOfficeArea(string $filename): array
    {
        $normalized = strtolower($filename);
        if (str_contains($normalized, 'hud')) {
            return ['hud', 1];
        }

        if (preg_match('/(?:floor|lantai)[ _-]*([123])/', $normalized, $matches) === 1) {
            $floor = (int) $matches[1];

            return ['lantai '.$floor, $floor];
        }

        return ['general', 1];
    }

    /**
     * Bangun metadata file dan petakan ke salah satu dari 15 spesialis.
     *
     * @return array<string, mixed>|null
     */
    private function buildFileEntry(string $fullPath, string $relPath, int $now): ?array
    {
        $role = $this->classifyPath($relPath);
        if ($role === null) {
            return null;
        }

        $modified = @filemtime($fullPath);
        $size = @filesize($fullPath);
        if ($modified === false || $size === false) {
            return null;
        }

        $age = max(0, $now - $modified);
        $meta = self::SPECIALISTS[$role];

        return [
            'path' => $relPath,
            'filename' => basename($relPath),
            'modified' => (int) $modified,
            'age_seconds' => (int) $age,
            'size' => (int) $size,
            'role' => $role,
            'role_label' => $meta['label'],
            'action' => $meta['action'],
            'floor' => $meta['floor'],
            'active' => $age <= self::ACTIVE_WINDOW_SECONDS,
        ];
    }

    private function isIgnoredPath(string $relPath): bool
    {
        $relPath = ltrim(str_replace('\\', '/', $relPath), '/');
        foreach (self::IGNORED_PREFIXES as $prefix) {
            if (str_starts_with($relPath, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Petakan path relatif proyek ke salah satu dari 15 spesialis universal.
     */
    public function classifyPath(string $relPath): ?string
    {
        $relPath = ltrim(str_replace('\\', '/', $relPath), '/');
        if ($relPath === '' || $this->isIgnoredPath($relPath)) {
            return null;
        }

        $base = basename($relPath);
        $lower = strtolower($relPath);
        $lowerBase = strtolower($base);

        // 14. Bug Hunter & Log Medic: storage/logs/laravel.log
        if ($lower === 'storage/logs/laravel.log') {
            return 'bug_hunter';
        }

        // 13. QA & Automated Tester: tests/* atau *Test.php
        if (str_starts_with($lower, 'tests/') || str_ends_with($base, 'Test.php')) {
            return 'qa_tester';
        }

        // 11. Auth & Security Guard: *Middleware*, views/auth/*, atau *Auth* di app/
        if (
            str_contains($lowerBase, 'middleware') ||
            str_contains($lower, 'middleware/') ||
            str_contains($lower, 'views/auth/') ||
            (str_starts_with($lower, 'app/') && str_contains($lowerBase, 'auth'))
        ) {
            return 'security_guard';
        }

        // 7. API & Webhook Integrator: routes/api.php, *Api*, *Webhook*
        if (
            $lower === 'routes/api.php' ||
            str_contains($lower, 'webhook') ||
            preg_match('/(^|\/|_)api([A-Z0-9_.]|$)/', $base) === 1 ||
            str_contains($lower, '/api/')
        ) {
            return 'api_integrator';
        }

        // 8. Database Migration Builder: database/migrations/*
        if (str_starts_with($lower, 'database/migrations/')) {
            return 'migration_builder';
        }

        // 9. Database Seeder & Storage Keeper: database/seeders/*, factories, *.sqlite, *.sql
        if (
            str_starts_with($lower, 'database/seeders/') ||
            str_starts_with($lower, 'database/factories/') ||
            preg_match('/\.(sqlite|sqlite3|db|sql)$/i', $base) === 1
        ) {
            return 'storage_keeper';
        }

        // 10. System Architect & Router: routes/web.php, AGENTS.md, .agent/*, routes/*
        if (
            $lower === 'routes/web.php' ||
            str_starts_with($lower, 'routes/') ||
            $base === 'AGENTS.md' ||
            $base === 'CLAUDE.md' ||
            str_starts_with($lower, '.agent/')
        ) {
            return 'system_architect';
        }

        // 15. Technical Writer & Docs Keeper: *.md atau docs/*
        if (str_ends_with($lowerBase, '.md') || str_starts_with($lower, 'docs/')) {
            return 'docs_writer';
        }

        // 4. Media & Asset Curator: aset gambar/font atau folder public/images & storage
        if (
            preg_match('/\.(png|jpe?g|gif|svg|webp|ico|avif)$/i', $base) === 1 ||
            str_starts_with($lower, 'public/images/') ||
            str_starts_with($lower, 'storage/app/')
        ) {
            return 'media_curator';
        }

        // 2. CSS & Styling Artist: *.css, *.scss, tailwind*
        if (
            preg_match('/\.(css|scss|sass|less)$/i', $base) === 1 ||
            str_starts_with($lowerBase, 'tailwind')
        ) {
            return 'css_artist';
        }

        // 12. DevOps & Environment Manager (cek config & root manifest sebelum *.js agar vite.config.js / package.json masuk DevOps)
        if (
            in_array($lowerBase, ['composer.json', 'composer.lock', 'package.json', 'package-lock.json', '.env', '.env.example', 'phpunit.xml', 'boost.json'], true) ||
            str_starts_with($lowerBase, 'vite.config.') ||
            str_starts_with($lower, 'config/')
        ) {
            return 'devops_manager';
        }

        // 3. Frontend Interactivity Dev: *.js, *.ts
        if (preg_match('/\.(js|mjs|ts|tsx)$/i', $base) === 1) {
            return 'frontend_dev';
        }

        // 1. UI Layout Architect: *.blade.php, *.html, *.jsx, *.vue
        if (
            str_ends_with($lowerBase, '.blade.php') ||
            preg_match('/\.(html|htm|jsx|vue)$/i', $base) === 1
        ) {
            return 'ui_architect';
        }

        // 6. Data Model & ORM Specialist: app/Models/* atau schemas/*
        if (str_starts_with($lower, 'app/models/') || str_starts_with($lower, 'schemas/') || str_contains($lower, '/schemas/')) {
            return 'model_specialist';
        }

        // 5. Core Controller Engineer: *Controller.php, app/Http/*, services/*
        if (
            str_ends_with($base, 'Controller.php') ||
            str_starts_with($lower, 'app/http/') ||
            str_starts_with($lower, 'services/') ||
            str_starts_with($lower, 'app/services/')
        ) {
            return 'backend_engineer';
        }

        return null;
    }

    /**
     * Pantau pertumbuhan ukuran & waktu modifikasi storage/logs/laravel.log.
     *
     * @return array<string, mixed>
     */
    private function inspectLaravelLog(int $now, string $root): array
    {
        $logPath = base_path('storage/logs/laravel.log');

        if (! is_file($logPath)) {
            return [
                'exists' => false,
                'path' => 'storage/logs/laravel.log',
                'size' => 0,
                'modified' => 0,
                'age_seconds' => null,
                'grew' => false,
                'delta_bytes' => 0,
                'active' => false,
            ];
        }

        clearstatcache(true, $logPath);
        $size = (int) (@filesize($logPath) ?: 0);
        $modified = (int) (@filemtime($logPath) ?: 0);
        $age = max(0, $now - $modified);

        $statePath = storage_path('framework/cache/ai_office_laravel_log_state.json');
        $prevState = [];
        if (is_file($statePath)) {
            $decoded = json_decode((string) @file_get_contents($statePath), true);
            if (is_array($decoded)) {
                $prevState = $decoded;
            }
        }

        $prevSize = isset($prevState['last_size']) ? (int) $prevState['last_size'] : null;
        $prevModified = isset($prevState['last_modified']) ? (int) $prevState['last_modified'] : null;
        $lastGrowthAt = isset($prevState['last_growth_at']) ? (int) $prevState['last_growth_at'] : null;
        $lastDelta = isset($prevState['last_delta']) ? (int) $prevState['last_delta'] : 0;

        $grewNow = false;
        $deltaBytes = 0;

        if ($prevSize === null) {
            if ($age <= self::ACTIVE_WINDOW_SECONDS && $size > 0) {
                $grewNow = true;
                $lastGrowthAt = $modified;
                $deltaBytes = $size;
            }
        } elseif ($size > $prevSize) {
            $grewNow = true;
            $deltaBytes = $size - $prevSize;
            $lastGrowthAt = max($modified, $now - min($age, 1));
            $lastDelta = $deltaBytes;
        } elseif ($size < $prevSize) {
            $lastGrowthAt = null;
            $lastDelta = 0;
        } elseif ($modified > ($prevModified ?? 0) && $size > 0) {
            $grewNow = true;
            $lastGrowthAt = $modified;
        }

        $recentGrowth = $lastGrowthAt !== null && ($now - $lastGrowthAt) <= self::ACTIVE_WINDOW_SECONDS;
        $active = $size > 0 && $age <= self::ACTIVE_WINDOW_SECONDS && ($grewNow || $recentGrowth);

        $nextState = [
            'last_size' => $size,
            'last_modified' => $modified,
            'last_growth_at' => $active ? ($lastGrowthAt ?? $modified) : null,
            'last_delta' => $active ? ($deltaBytes > 0 ? $deltaBytes : $lastDelta) : 0,
        ];

        $stateDir = dirname($statePath);
        if (! is_dir($stateDir)) {
            @mkdir($stateDir, 0775, true);
        }
        @file_put_contents($statePath, json_encode($nextState));

        return [
            'exists' => true,
            'path' => ltrim(str_replace($root, '', str_replace('\\', '/', realpath($logPath) ?: $logPath)), '/'),
            'size' => $size,
            'modified' => $modified,
            'age_seconds' => $age,
            'grew' => $grewNow || $recentGrowth,
            'delta_bytes' => $active ? ($deltaBytes > 0 ? $deltaBytes : $lastDelta) : 0,
            'active' => $active,
        ];
    }
}
