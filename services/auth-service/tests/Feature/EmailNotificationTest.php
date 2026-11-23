<?php

namespace Tests\Feature;

use App\Mail\NotificationMail;
use App\Models\Role;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Mockery;
use Tests\TestCase;

/**
 * Notifications email — file d'attente (database), Mailpit en dev.
 *
 * SQLite :memory: ; Mail::fake() intercepte les mails mis en file.
 * Aucun SMTP réel, aucune base de travail.
 */
class EmailNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function seedRoles(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
    }

    private function makeUser(string $roleName, bool $active = true): User
    {
        $user = User::create([
            'first_name' => 'Test',
            'last_name' => ucfirst($roleName),
            'email' => 'mail_'.uniqid().'@test.tg',
            'password' => Hash::make('secret123'),
            'is_active' => $active,
        ]);
        $user->assignRole(Role::where('name', $roleName)->firstOrFail());

        return $user;
    }

    private function service(): NotificationService
    {
        return app(NotificationService::class);
    }

    public function test_notify_user_queues_email_with_absolute_url(): void
    {
        $this->seedRoles();
        Mail::fake();
        $author = $this->makeUser('gestionnaire_patrimonial');

        $this->service()->notifyUser(
            $author,
            'movement.validated',
            'Votre mouvement a été validé',
            'Commentaire : ok',
            '/mouvements/abc-123',
            true
        );

        Mail::assertQueued(NotificationMail::class, 1);

        $mailable = Mail::queued(NotificationMail::class)->first();
        $this->assertSame('movement.validated', $mailable->type);
        $this->assertSame('Votre mouvement a été validé', $mailable->title);
        // Lien absolu (APP_URL), jamais le chemin relatif stocké en base
        $this->assertMatchesRegularExpression('#^https?://#', $mailable->url);
        $this->assertStringEndsWith('/mouvements/abc-123', $mailable->url);
        $this->assertStringNotContainsString('token', $mailable->url);
    }

    public function test_no_email_when_flag_disabled(): void
    {
        $this->seedRoles();
        Mail::fake();
        $author = $this->makeUser('gestionnaire_patrimonial');

        // email = false (défaut) : notification interne seule
        $this->service()->notifyUser($author, 'campaign.created', 'Campagne créée', null, '/inventaires/x');

        Mail::assertNothingQueued();
        $this->assertSame(1, \App\Models\Notification::count());
    }

    public function test_dedup_blocks_both_notification_and_email(): void
    {
        $this->seedRoles();
        Mail::fake();
        $author = $this->makeUser('gestionnaire_patrimonial');

        $svc = $this->service();
        $svc->notifyUser($author, 'movement.rejected', 'Votre mouvement a été rejeté', null, '/mouvements/m1', true);
        $svc->notifyUser($author, 'movement.rejected', 'Votre mouvement a été rejeté', null, '/mouvements/m1', true);

        $this->assertSame(1, \App\Models\Notification::count());
        Mail::assertQueued(NotificationMail::class, 1);
    }

    public function test_notify_fans_out_emails_only_to_inserted_recipients(): void
    {
        $this->seedRoles();
        Mail::fake();

        $active = $this->makeUser('comptable_matieres');   // reports.export
        $inactive = $this->makeUser('comptable_matieres', false);

        $inserted = $this->service()->notify(
            ['reports.export'],
            'campaign.closed',
            'Campagne clôturée',
            null,
            '/inventaires/c1',
            null,
            true
        );

        $this->assertSame(1, $inserted); // l'inactif est exclu
        Mail::assertQueued(NotificationMail::class, 1);

        $mailable = Mail::queued(NotificationMail::class)->first();
        $this->assertTrue($mailable->hasTo($active->email));
    }

    public function test_email_failure_is_logged_not_thrown(): void
    {
        $this->seedRoles();
        Log::spy();

        $author = $this->makeUser('gestionnaire_patrimonial');

        // Mailer qui échoue (SMTP down) : l'exception ne doit pas remonter
        $broken = Mockery::mock();
        $broken->shouldReceive('to')->andThrow(new \RuntimeException('SMTP injoignable'));
        Mail::swap($broken);

        $this->service()->notifyUser($author, 'movement.validated', 'Validé', null, '/mouvements/x', true);

        // La notification interne est quand même insérée
        $this->assertSame(1, \App\Models\Notification::count());
        Log::shouldHaveReceived('warning')
            ->with('NotificationService : email non mis en file', Mockery::type('array'));
    }

    public function test_email_throttle_per_recipient(): void
    {
        $this->seedRoles();
        Mail::fake();
        $author = $this->makeUser('gestionnaire_patrimonial');

        // 12 événements distincts (types différents → pas de dédup)
        for ($i = 1; $i <= 12; $i++) {
            $this->service()->notifyUser(
                $author,
                "test.event.$i",
                "Événement $i",
                null,
                null,
                true
            );
        }

        // Throttle : 10 emails max / 60 s par destinataire
        $this->assertSame(12, \App\Models\Notification::count());
        $this->assertCount(10, Mail::queued(NotificationMail::class));
    }

    public function test_inactive_user_gets_no_notification_nor_email(): void
    {
        $this->seedRoles();
        Mail::fake();
        $inactive = $this->makeUser('gestionnaire_patrimonial', false);

        $this->service()->notifyUser($inactive, 'movement.validated', 'Validé', null, '/x', true);

        $this->assertSame(0, \App\Models\Notification::count());
        Mail::assertNothingQueued();
    }
}
