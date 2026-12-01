import assert from 'node:assert/strict';
import { existsSync, readFileSync } from 'node:fs';
import test from 'node:test';

const read = (path) => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');

test('email is disabled by default and the old foundation stack is gone', () => {
    assert.match(read('config/email-notifications.php'), /env\('UIM_EMAIL_NOTIFICATIONS_ENABLED', false\)/);
    assert.equal(existsSync(new URL('../../app/Services/EmailNotifications', import.meta.url)), false);
    assert.equal(existsSync(new URL('../../app/Jobs/DeliverNotificationEmail.php', import.meta.url)), false);
    assert.equal(existsSync(new URL('../../app/Console/Commands/RecoverNotificationEmails.php', import.meta.url)), false);
    assert.equal(existsSync(new URL('../../app/Providers/EmailNotificationServiceProvider.php', import.meta.url)), false);
    assert.equal(existsSync(new URL('../../app/Mail/CommitteeRequestDecisionMail.php', import.meta.url)), false);
    assert.equal(existsSync(new URL('../../resources/views/emails/committee-request-decision.blade.php', import.meta.url)), false);
    assert.doesNotMatch(read('routes/console.php'), /recover-email/);
});

test('existing in-app notifications stay database-only', () => {
    for (const name of ['RequestDecided', 'DocumentWorkflowUpdated', 'CommitteeRequestUpdated', 'OfferReceived']) {
        assert.match(read(`app/Notifications/${name}.php`), /return \['database'\];/);
    }
    assert.match(read('app/Notifications/MemberEmailNotification.php'), /return \['mail'\];/);
    assert.match(read('tests/Feature/NotificationPrivacyTest.php'), /assertSame\(\['database'\], \$notification->via\(\$user\)/);
});

test('intent row, unique key and after-commit dispatch provide duplicate prevention', () => {
    const migration = read('database/migrations/2026_11_29_120000_create_notification_emails.php');
    assert.match(migration, /char\('dedupe_key', 64\)->unique\(\)/);
    assert.doesNotMatch(migration, /\$table->[^;]*(body|payload|subject|address)/);

    const service = read('app/Services/MemberEmails.php');
    assert.match(service, /hash\('sha256', \$event\.'\|'\.\$recipient->getKey\(\)\)/);
    assert.match(service, /1062/);
    assert.match(service, /config\('email-notifications\.enabled'\) !== true/);
    assert.match(service, /DB::transaction\(/);
    assert.match(service, /CommittedEffect::defer/);

    const job = read('app/Jobs/SendMemberEmail.php');
    assert.match(job, /afterCommit\(\)/);
    assert.match(job, /onQueue\('notifications'\)/);
    assert.match(job, /\$tries = 3/);
    assert.match(job, /return \[60, 300\];/);
    assert.match(job, /\$row->sent_at !== null/);
    assert.match(job, /DB::transaction\(/);
    assert.match(job, /lockForUpdate\(\)/);
});

test('workflow effects run only after the owning transaction commits', () => {
    assert.match(read('app/Support/CommittedEffect.php'), /afterCommit\(/);
    assert.match(read('app/Support/CommittedEffect.php'), /catch \(Throwable\)/);
    for (const path of ['app/Services/CommitteeRequests.php', 'app/Services/DocumentRequests.php', 'app/Services/DocumentVersions.php']) {
        const source = read(path);
        assert.match(source, /CommittedEffect::defer/);
        assert.doesNotMatch(source, /EmailNotifications\\/);
    }
});

test('address verification is invalidated on change and refreshed only from verified Google claims', () => {
    const changes = read('app/Services/MemberAccountChanges.php');
    assert.match(changes, /if \(\$emailChanged\) \{[\s\S]*?email_verified_at\s*=\s*null/);
    const google = read('app/Http/Controllers/Auth/GoogleController.php');
    assert.match(google, /googleIdentityIsValid\(\$google, \$email\)/);
    assert.match(google, /email_verified_at\s*=\s*now\(\)/);
    assert.ok(google.indexOf('googleIdentityIsValid($google, $email)') < google.indexOf('email_verified_at = now()'));
    assert.match(read('app/Services/MemberEmails.php'), /email_verified_at/);
});

test('approved workflow transitions queue generic member mail to existing recipient sets', () => {
    const committee = read('app/Services/CommitteeRequests.php');
    assert.doesNotMatch(committee, /notifyRequesterOfDecision|Mail::to\(\$email\)/);
    for (const method of ['submitForReview', 'claimReview', 'completeReview', 'recordFinalDecision', 'complete']) {
        const start = committee.indexOf(`function ${method}(`);
        const end = committee.indexOf('\n    public static function ', start + 1);
        assert.ok(start >= 0, `${method} exists`);
        assert.match(committee.slice(start, end < 0 ? undefined : end), /MemberEmails::queue|emailMembers/,
            `${method} queues mail`);
    }

    const documentWorkflow = read('app/Services/DocumentWorkflow.php');
    assert.match(documentWorkflow, /MemberEmails::queue/);
    assert.match(documentWorkflow, /'Document approved'/);
    assert.match(documentWorkflow, /'Document rejected'/);

    const requests = read('app/Services/DocumentRequests.php');
    assert.match(requests, /MemberEmails::queue/);
    assert.match(requests, /Document access request received/);
    assert.match(requests, /Document offer received/);
    assert.match(requests, /member\.requests\.show/);
});

test('email bodies remain generic and links use existing authenticated member routes', () => {
    const notification = read('app/Notifications/MemberEmailNotification.php');
    assert.match(notification, /foreach \(\$this->lines as \$line\)/);
    assert.match(notification, /->action\(\$this->actionLabel, \$this->actionUrl\)/);
    const queue = read('app/Services/MemberEmails.php');
    assert.match(queue, /str_starts_with\(\$actionUrl, \$base\)/);
    assert.match(read('routes/web.php'), /Route::get\('\/requests\/\{docRequest\}'/);
});

test('admin-provisioned members can request Laravel signed verification without Google OAuth', () => {
    assert.match(read('app/Models/User.php'), /implements MustVerifyEmail/);
    const controller = read('app/Http/Controllers/Member/EmailVerificationController.php');
    assert.match(controller, /EmailVerificationRequest/);
    assert.match(controller, /email-notifications\.enabled/);
    assert.match(read('routes/web.php'), /email\/verification-notification/);
    assert.match(read('routes/web.php'), /email\/verify\/\{id\}\/\{hash\}/);
    assert.match(read('routes/web.php'), /->middleware\('signed', 'throttle:10,1'\)/);
    assert.match(read('resources/views/member/profile.blade.php'), /member\.email\.verification-notification/);
    assert.match(read('app/Services/ProtectedProfileChanges.php'), /email_verified_at\s*=\s*null/);
});
