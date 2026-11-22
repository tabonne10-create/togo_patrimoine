<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\Role;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * Notifications internes — environnement isolé.
 *
 * SQLite :memory: pour auth ; les services aval sont simulés par
 * Http::fake. Aucune base ni fichier de travail n'est touché.
 */
class NotificationFlowTest extends TestCase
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
            'email' => 'notif_'.uniqid().'@test.tg',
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

    // ------------------------- FAN-OUT -------------------------

    public function test_notify_fans_out_to_active_users_with_permission(): void
    {
        $this->seedRoles();
        $gest1 = $this->makeUser('gestionnaire_patrimonial');
        $gest2 = $this->makeUser('gestionnaire_patrimonial');
        $compta = $this->makeUser('comptable_matieres');

        $count = $this->service()->notify(
            ['assets.update'], 'test.event', 'Titre test', 'Corps', '/patrimoine'
        );

        // assets.update : gestionnaires + admin (seedé ? non — pas de UserSeeder)
        $this->assertSame(2, $count);
        $this->assertSame(2, Notification::where('type', 'test.event')->count());
        $this->assertTrue(
            Notification::where('user_id', $gest1->id)->exists()
            && Notification::where('user_id', $gest2->id)->exists()
        );
        $this->assertFalse(Notification::where('user_id', $compta->id)->exists());
    }

    public function test_inactive_user_is_excluded(): void
    {
        $this->seedRoles();
        $this->makeUser('gestionnaire_patrimonial', active: false);
        $active = $this->makeUser('gestionnaire_patrimonial');

        $this->service()->notify(['assets.update'], 'test.event', 'Titre');

        $this->assertSame(1, Notification::where('type', 'test.event')->count());
        $this->assertTrue(Notification::where('user_id', $active->id)->exists());
    }

    public function test_multi_role_user_gets_single_notification(): void
    {
        $this->seedRoles();
        $user = $this->makeUser('gestionnaire_patrimonial');
        // Second rôle avec la même permission cible.
        $user->assignRole(Role::where('name', 'comptable_matieres')->firstOrFail());

        $count = $this->service()->notify(['movements.validate'], 'test.event', 'Titre');

        // movements.validate : comptable seul (gestionnaire n'a pas cette permission)
        $this->assertSame(1, $count);
        $this->assertSame(1, Notification::where('user_id', $user->id)->count());
    }

    public function test_permission_without_recipients_logs_warning_and_returns_zero(): void
    {
        $this->seedRoles();
        Log::spy();

        $count = $this->service()->notify(['inventaire.inexistante'], 'test.event', 'Titre');
        $count2 = $this->service()->notify(['audit.view'], 'test.event', 'Titre'); // aucun user auditeur

        $this->assertSame(0, $count);
        $this->assertSame(0, $count2);
        $this->assertSame(0, Notification::count());
        Log::shouldHaveReceived('warning')->atLeast()->once();
    }

    public function test_actor_is_excluded(): void
    {
        $this->seedRoles();
        $gest = $this->makeUser('gestionnaire_patrimonial');
        $other = $this->makeUser('gestionnaire_patrimonial');

        $count = $this->service()->notify(['assets.update'], 'test.event', 'Titre', null, null, $gest);

        $this->assertSame(1, $count);
        $this->assertFalse(Notification::where('user_id', $gest->id)->exists());
        $this->assertTrue(Notification::where('user_id', $other->id)->exists());
    }

    // ------------------------- DÉDUPLICATION -------------------------

    public function test_dedup_skips_unread_duplicate_within_window(): void
    {
        $this->seedRoles();
        $this->makeUser('gestionnaire_patrimonial');

        $this->service()->notify(['assets.update'], 'test.event', 'Titre', null, '/patrimoine/1');
        $count = $this->service()->notify(['assets.update'], 'test.event', 'Titre', null, '/patrimoine/1');

        $this->assertSame(0, $count);
        $this->assertSame(1, Notification::where('type', 'test.event')->count());
    }

    public function test_dedup_allows_new_notification_after_read_or_window(): void
    {
        $this->seedRoles();
        $user = $this->makeUser('gestionnaire_patrimonial');

        $this->service()->notify(['assets.update'], 'test.event', 'Titre', null, '/patrimoine/1');
        // Notification marquée lue → plus de blocage dédup.
        Notification::where('user_id', $user->id)->update(['read_at' => now()]);

        $count = $this->service()->notify(['assets.update'], 'test.event', 'Titre', null, '/patrimoine/1');
        $this->assertSame(1, $count);

        // Fenêtre expirée → nouveau possible même non lue.
        Notification::where('user_id', $user->id)->update(['created_at' => now()->subMinutes(30)]);
        $count2 = $this->service()->notify(['assets.update'], 'test.event', 'Titre', null, '/patrimoine/1');
        $this->assertSame(1, $count2);
    }

    public function test_different_link_is_not_deduplicated(): void
    {
        $this->seedRoles();
        $this->makeUser('gestionnaire_patrimonial');

        $this->service()->notify(['assets.update'], 'test.event', 'Titre', null, '/patrimoine/1');
        $count = $this->service()->notify(['assets.update'], 'test.event', 'Titre', null, '/patrimoine/2');

        $this->assertSame(1, $count);
    }

    // ------------------------- LIENS -------------------------

    public function test_external_and_ambiguous_links_are_rejected(): void
    {
        $this->seedRoles();
        $this->makeUser('gestionnaire_patrimonial');
        Log::spy();

        $i = 0;
        foreach (['https://evil.com/x', '//evil.com', '/\evil.com', 'patrimoine/1', ''] as $bad) {
            // Type distinct à chaque appel : sinon la dédup (type+lien)
            // absorberait les notifications identiques.
            $this->service()->notify(['assets.update'], 'test.event.'.$i++, 'Titre', null, $bad);
        }

        $this->assertSame(5, Notification::count());
        $this->assertSame(5, Notification::whereNull('link')->count());
        Log::shouldHaveReceived('warning')->atLeast()->times(5);
    }

    public function test_internal_link_is_kept(): void
    {
        $this->seedRoles();
        $this->makeUser('gestionnaire_patrimonial');

        $this->service()->notify(['assets.update'], 'test.event', 'Titre', null, '/inventaires/abc');

        $this->assertSame('/inventaires/abc', Notification::first()->link);
    }

    // ------------------------- NOTIFYUSER -------------------------

    public function test_notify_user_targets_single_active_user(): void
    {
        $this->seedRoles();
        $target = $this->makeUser('gestionnaire_patrimonial');
        $this->makeUser('gestionnaire_patrimonial');

        $this->service()->notifyUser($target, 'movement.validated', 'Votre mouvement a été validé', null, '/mouvements/x');

        $this->assertSame(1, Notification::count());
        $this->assertSame($target->id, Notification::first()->user_id);
        $this->assertSame('movement.validated', Notification::first()->type);
    }

    public function test_notify_user_skips_inactive_recipient(): void
    {
        $this->seedRoles();
        $inactive = $this->makeUser('gestionnaire_patrimonial', active: false);

        $this->service()->notifyUser($inactive, 'test.event', 'Titre');

        $this->assertSame(0, Notification::count());
    }

    // ------------------- ÉVÉNEMENT MOUVEMENT (auteur) -------------------

    public function test_movement_validated_notifies_author_without_movements_create(): void
    {
        $this->seedRoles();
        $gest = $this->makeUser('gestionnaire_patrimonial'); // PAS movements.validate, PAS movements.create côté comptable
        $compta = $this->makeUser('comptable_matieres');

        Http::fake([
            '*/api/movements/*/validate' => Http::response([
                'message' => 'Mouvement validé.',
                'movement' => ['id' => 'mov-1', 'requested_by' => $gest->id, 'status' => 'valide'],
            ], 200),
        ]);

        $movementId = 'bbbbbbbb-cccc-dddd-eeee-ffffffffffff';
        $this->actingAs($compta)->post('/mouvements/'.$movementId.'/valider')
            ->assertSessionHasNoErrors();

        // L'auteur (gestionnaire) est notifié même sans movements.create.
        $this->assertTrue(
            Notification::where('user_id', $gest->id)
                ->where('type', 'movement.validated')->exists()
        );
    }

    // ------------------------- HTTP /notifications -------------------------

    public function test_notifications_page_requires_permission(): void
    {
        $this->seedRoles();
        $auditeur = $this->makeUser('auditeur'); // audit.view, PAS notifications.view
        $gest = $this->makeUser('gestionnaire_patrimonial');

        $this->actingAs($auditeur)->get('/notifications')->assertForbidden();
        $this->actingAs($gest)->get('/notifications')->assertOk();
    }

    public function test_mark_read_only_own_notification(): void
    {
        $this->seedRoles();
        $gest = $this->makeUser('gestionnaire_patrimonial');
        $other = $this->makeUser('gestionnaire_patrimonial');

        $this->service()->notifyUser($gest, 'test.event', 'Pour gest');
        $this->service()->notifyUser($other, 'test.event', 'Pour other');

        $gestNotif = Notification::where('user_id', $gest->id)->first();
        $otherNotif = Notification::where('user_id', $other->id)->first();

        // Tentative de lecture de la notification d'autrui → 404.
        $this->actingAs($gest)->post('/notifications/'.$otherNotif->id.'/lu')->assertNotFound();
        $this->assertNull($otherNotif->fresh()->read_at);

        // Lecture de sa propre notification → OK.
        $this->actingAs($gest)->post('/notifications/'.$gestNotif->id.'/lu')->assertRedirect();
        $this->assertNotNull($gestNotif->fresh()->read_at);
        $this->assertNull($otherNotif->fresh()->read_at);
    }

    public function test_pagination_two_pages_for_45_notifications(): void
    {
        $this->seedRoles();
        $gest = $this->makeUser('gestionnaire_patrimonial');

        $rows = [];
        $now = now();
        for ($i = 0; $i < 45; $i++) {
            $rows[] = [
                'id' => (string) \Illuminate\Support\Str::uuid(),
                'user_id' => $gest->id,
                'type' => 'test.event',
                'title' => "Notif {$i}",
                'link' => null,
                'dedupe_key' => null,
                'read_at' => null,
                'created_at' => $now->copy()->subSeconds($i),
                'updated_at' => $now,
            ];
        }
        \DB::table('notifications')->insert($rows);

        $response = $this->actingAs($gest)->get('/notifications');
        $response->assertOk();
        $paginator = $response->viewData('notifications');
        $this->assertSame(2, $paginator->lastPage());
        $this->assertCount(25, $paginator->items());

        $this->actingAs($gest)->get('/notifications?page=2')->assertOk();
    }

    public function test_mark_all_read_does_not_touch_other_users(): void
    {
        $this->seedRoles();
        $gest = $this->makeUser('gestionnaire_patrimonial');
        $other = $this->makeUser('gestionnaire_patrimonial');

        $this->service()->notifyUser($gest, 'test.a', 'A1');
        $this->service()->notifyUser($gest, 'test.b', 'A2');
        $this->service()->notifyUser($other, 'test.a', 'B1');

        $this->actingAs($gest)->post('/notifications/tout-lu')->assertRedirect();

        $this->assertSame(0, Notification::where('user_id', $gest->id)->whereNull('read_at')->count());
        $this->assertSame(1, Notification::where('user_id', $other->id)->whereNull('read_at')->count());
    }
}
