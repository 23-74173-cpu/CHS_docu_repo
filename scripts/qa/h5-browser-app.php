<?php

use App\Models\CommitteeRequest;
use App\Models\CommitteeWorkflowAuthority;
use App\Models\Document;
use App\Models\DocumentRequest;
use App\Models\DocumentShare;
use App\Models\Folder;
use App\Models\FolderGrant;
use App\Models\SiteContent;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use App\Services\FolderProvisioner;
use App\Services\FolderService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Migrations\DatabaseMigrationRepository;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

require dirname(__DIR__, 2).'/vendor/autoload.php';

/** Narrow QA bootstrap and CLI-only run-owned fixture observations; no new HTTP API. */
final class H5BrowserApp
{
    public const SCHEMA = 'test_uim_h5_simple_phpunit';

    public static function require(bool $ok): void
    {
        if (! $ok) {
            throw new RuntimeException('H5 browser isolation guard refused.');
        }
    }

    public static function runtime(): string
    {
        $path = (string) getenv('H5_BROWSER_RUNTIME');
        self::require(preg_match('~\A/tmp/opencode/h5-uat-[a-zA-Z0-9_]+\z~D', $path) === 1);
        self::require(realpath($path) === $path && (fileperms($path) & 0777) === 0700 && fileowner($path) === posix_getuid());

        return $path;
    }

    /** @return array<string, mixed> */
    public static function database(): array
    {
        self::require(preg_match('/\A[0-9a-f]{48}\z/D', (string) getenv('DB_PASSWORD')) === 1);

        return ['default' => 'mariadb', 'migrations' => ['table' => 'migrations'], 'connections' => ['mariadb' => [
            'driver' => 'mariadb', 'host' => '127.0.0.1', 'port' => '3317',
            'database' => self::SCHEMA, 'username' => 'uim_h5_simple_browser', 'password' => getenv('DB_PASSWORD'),
            'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'prefix' => '',
            'strict' => true, 'timezone' => '+00:00', 'engine' => 'InnoDB',
        ]]];
    }

    public static function application(): Application
    {
        $runtime = self::runtime();
        $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
        $app->useEnvironmentPath($runtime);
        $app->useStoragePath($runtime);
        $app->afterBootstrapping(LoadConfiguration::class, function ($app): void {
            $app['config']->set('database', self::database());
            $app['config']->set('committees.allow_demo', false);
            $app['config']->set('app.url', 'http://127.0.0.1:8017');
        });
        $app->make(Kernel::class)->bootstrap();
        self::require($app->environment('testing') && ! $app->configurationIsCached());
        Http::preventStrayRequests();
        $db = DB::connection();
        $identity = $db->selectOne('SELECT DATABASE() db, CURRENT_USER() account, VERSION() version, @@session.time_zone tz, @@session.check_constraint_checks enabled');
        self::require($identity->db === self::SCHEMA && $identity->account === 'uim_h5_simple_browser@%');
        self::require(str_starts_with($identity->version, '13.0.2-MariaDB') && $identity->tz === '+00:00' && (int) $identity->enabled === 1);
        $scoped = 0;
        foreach ($db->select('SHOW GRANTS FOR CURRENT_USER()') as $row) {
            $grant = str_replace('\\_', '_', (string) array_values((array) $row)[0]);
            if (str_starts_with($grant, 'GRANT USAGE ON *.* TO ')) {
                self::require(! str_contains($grant, 'WITH GRANT OPTION'));
            } else {
                self::require(str_starts_with($grant, 'GRANT SELECT, INSERT, UPDATE, DELETE ON `'.self::SCHEMA.'`.* TO '));
                self::require(! str_contains($grant, 'WITH GRANT OPTION'));
                $scoped++;
            }
        }
        self::require($scoped === 1);
        $repository = new DatabaseMigrationRepository($app['db'], 'migrations');
        $expected = array_map(fn ($path) => basename($path, '.php'), glob(dirname(__DIR__, 2).'/database/migrations/*.php'));
        sort($expected);
        $actual = $repository->getRan();
        sort($actual);
        self::require($actual === $expected && count($actual) === 54);

        return $app;
    }

    /** @return array<string, int> */
    public static function users(): array
    {
        $manifest = json_decode(file_get_contents(self::runtime().'/fixtures.json'), true, flags: JSON_THROW_ON_ERROR);
        self::require(count($manifest['users']) === 11);

        return $manifest['users'];
    }

    /** @param array<string, mixed> $input */
    public static function fixtures(array $input): array
    {
        $tag = (string) getenv('H5_BROWSER_TAG');
        self::require(preg_match('/\Ah5uat-[0-9a-f]{10}\z/D', $tag) === 1);
        self::require(count($input) === 11 && ! file_exists(self::runtime().'/fixtures.json'));
        $users = DB::transaction(function () use ($tag, $input): array {
            $users = [];
            foreach ($input as $key => $account) {
                self::require(preg_match('/\A(?:admin|unassigned|(?:cfim|chear|cads)\.(?:ph|cm|fo))\z/D', $key) === 1);
                self::require($account['email'] === $tag.'.'.$key.'@example.test');
                self::require(! User::where('email', $account['email'])->exists());
                [$committee, $position] = array_pad(explode('.', $key), 2, null);
                $position = ['ph' => 'Project Head', 'cm' => 'Member', 'fo' => 'Facilitating Officer'][$position] ?? null;
                $committee = $position === null ? null : $committee;
                $user = User::create([
                    'name' => 'SYNTHETIC H5 '.strtoupper($key).' '.$tag, 'email' => $account['email'],
                    'password' => $account['password'], 'role' => $key === 'admin' ? 'admin' : 'member',
                    'admin_role' => $key === 'admin' ? 'adviser' : null,
                    'committee_key' => $committee, 'position' => $position,
                ]);
                $users[$key] = (int) $user->id;
                if ($committee !== null) {
                    UserCommitteeAssignment::create(['user_id' => $user->id, 'committee_key' => $committee, 'position' => $position, 'active' => true]);
                    if ($position !== 'Member') {
                        CommitteeWorkflowAuthority::create(['committee_key' => $committee, 'stage' => $position === 'Project Head' ? 'review' : 'approval', 'user_id' => $user->id, 'active' => true]);
                    }
                }
            }
            FolderProvisioner::ensureAll();

            return $users;
        });
        $owner = User::findOrFail($users['cfim.ph']);
        $keyboardFolder = FolderService::create($owner, FolderService::personalRootFor($owner), $tag.'-keyboard');
        $result = ['users' => $users, 'shared_folder' => (int) Folder::where('scope', 'shared')->whereNull('parent_id')->firstOrFail()->id, 'keyboard_folder' => (int) $keyboardFolder->id];
        $handle = fopen(self::runtime().'/fixtures.json', 'x');
        self::require($handle !== false);
        fwrite($handle, json_encode($result, JSON_THROW_ON_ERROR));
        fclose($handle);

        return $result;
    }

    public static function resume(array $input): array
    {
        $users = self::users();
        foreach ($users as $key => $id) {
            if (isset($input['passwords'][$key])) {
                $user = User::findOrFail((int) $id);
                $user->password = $input['passwords'][$key];
                $user->save();
            }
        }

        foreach (['committees', 'council', 'leaders'] as $key) {
            if (! array_key_exists($key, $input) || $input[$key] === null) {
                continue;
            }
            $payload = $input[$key];
            $existing = SiteContent::query()->where('key', $key)->first();
            if ($existing && $existing->draft === $payload && $existing->published === $payload) {
                continue;
            }
            if ($existing) {
                $existing->draft = $payload;
                $existing->published = $payload;
                $existing->save();
            } else {
                SiteContent::create(['key' => $key, 'draft' => $payload, 'published' => $payload]);
            }
        }

        return ['fixture_control_applied' => true];
    }

    public static function snapshot(): array
    {
        $ids = array_values(self::users());
        $documents = Document::whereIn('uploaded_by', $ids)->orderBy('id')->get(['id', 'title', 'committee_key', 'status', 'uploaded_by']);

        return [
            'documents' => $documents->toArray(),
            'committee_requests' => CommitteeRequest::whereIn('created_by', $ids)->orderBy('id')->get(['id', 'subject', 'committee_key', 'status', 'workflow_stage', 'assigned_to', 'approval_assignee_id'])->toArray(),
            'access_requests' => DocumentRequest::whereIn('created_by', $ids)->orderBy('id')->get(['id', 'subject', 'status', 'kind', 'from_committee_key', 'to_committee_key', 'fulfilled_at'])->toArray(),
            'shares' => DocumentShare::whereIn('document_id', $documents->modelKeys())->get(['id', 'document_id', 'committee_key', 'source', 'request_id', 'expires_at'])->toArray(),
        ];
    }

    /** Read-only, nonsecret observation of the retained U15 denial control. */
    public static function diagnose(): array
    {
        $users = self::users();
        $row = CommitteeRequest::whereIn('created_by', array_values($users))->findOrFail(24);
        $actors = [];
        foreach (['cfim.cm', 'cads.ph', 'cads.cm', 'cads.fo'] as $key) {
            $user = User::findOrFail($users[$key]);
            $actors[$key] = [
                'id' => $user->id,
                'committee_keys' => $user->committeeKeys(),
                'visible' => CommitteeRequest::visibleTo($user)->whereKey(24)->exists(),
                'can_complete_review' => $user->can('completeReview', $row),
                'assignments' => UserCommitteeAssignment::where('user_id', $user->id)->get(['committee_key', 'position', 'active', 'expires_at'])->toArray(),
            ];
        }

        return ['request' => $row->only(['id', 'created_by', 'committee_key', 'status', 'workflow_stage', 'assigned_to', 'approval_assignee_id', 'reviewed_by', 'updated_at']), 'actors' => $actors];
    }

    public static function control(array $input): array
    {
        $users = self::users();
        if (($input['action'] ?? '') === 'expire_share') {
            $share = DocumentShare::whereHas('document', fn ($query) => $query->whereIn('uploaded_by', array_values($users)))->findOrFail((int) $input['id']);
            self::require(in_array($share->source, ['committee_request', 'committee_offer'], true));
            $share->update(['expires_at' => now()->subMinute()]);
        } elseif (($input['action'] ?? '') === 'expire_assignment') {
            UserCommitteeAssignment::where('user_id', $users['cads.cm'])->where('committee_key', 'cads')->update(['expires_at' => now()->subMinute()]);
        } elseif (($input['action'] ?? '') === 'shared_folder_grant') {
            $folder = Folder::where('scope', 'shared')->whereNull('parent_id')->firstOrFail();
            FolderGrant::updateOrCreate(
                ['folder_id' => $folder->id, 'user_id' => $users['chear.cm']],
                ['can_view' => true, 'can_manage' => false, 'granted_by' => $users['admin']]
            );
        } elseif (($input['action'] ?? '') === 'shared_folder_revoke') {
            $folder = Folder::where('scope', 'shared')->whereNull('parent_id')->firstOrFail();
            FolderGrant::where('folder_id', $folder->id)
                ->where('user_id', $users['chear.cm'])
                ->delete();
        } elseif (($input['action'] ?? '') === 'ensure_member_assignment') {
            UserCommitteeAssignment::updateOrCreate(
                ['user_id' => $users[$input['user_key']], 'committee_key' => $input['committee_key']],
                ['position' => $input['position'], 'active' => true, 'expires_at' => null]
            );
        } else {
            self::require(false);
        }

        return ['fixture_control_applied' => true];
    }
}

try {
    if (PHP_SAPI === 'cli-server') {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $started = hrtime(true);
        register_shutdown_function(static function () use ($started, $path): void {
            $record = ['utc' => gmdate('c'), 'method' => $_SERVER['REQUEST_METHOD'], 'route' => $path,
                'status' => http_response_code(), 'duration_ms' => round((hrtime(true) - $started) / 1e6, 2)];
            file_put_contents(H5BrowserApp::runtime().'/'.'http-timings.jsonl', json_encode($record).PHP_EOL, FILE_APPEND | LOCK_EX);
        });
        $public = realpath(dirname(__DIR__, 2).'/public');
        $file = realpath($public.$path);
        if ($file !== false && str_starts_with($file, $public.'/') && is_file($file)
            && preg_match('~\A/(?:css/|js/|build/|assets/|favicon\.)~', (string) $path)) {
            return false;
        }
        H5BrowserApp::application()->handleRequest(Request::capture());
    } else {
        H5BrowserApp::require(in_array($argv[1] ?? '', ['fixtures', 'resume', 'snapshot', 'control', 'diagnose'], true));
        H5BrowserApp::application();
        $input = in_array($argv[1], ['fixtures', 'resume', 'control'], true) ? json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR) : [];
        $result = match ($argv[1]) {
            'fixtures' => H5BrowserApp::fixtures($input), 'resume' => H5BrowserApp::resume($input), 'snapshot' => H5BrowserApp::snapshot(), 'control' => H5BrowserApp::control($input), 'diagnose' => H5BrowserApp::diagnose(),
        };
        echo json_encode($result, JSON_THROW_ON_ERROR);
    }
} catch (Throwable $error) {
    $safe = 'H5 browser bootstrap refused: '.$error::class.' code '.$error->getCode().' line '.$error->getLine();
    if (PHP_SAPI === 'cli-server') {
        error_log($safe);
        http_response_code(500);
        echo 'H5 browser bootstrap refused.';
    } else {
        fwrite(STDERR, $safe.PHP_EOL);
        exit(2);
    }
}
