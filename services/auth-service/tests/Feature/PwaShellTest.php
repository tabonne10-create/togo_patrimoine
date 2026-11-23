<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Socle PWA (P1) — manifest, service worker, page hors ligne.
 * La logique de cache est testée dans tests/js/sw-core.test.mjs
 * (node --test) ; ici on vérifie le service HTTP et le HTML.
 */
class PwaShellTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $roleName = 'comptable_matieres'): User
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $user = User::create([
            'first_name' => 'Test',
            'last_name' => 'Pwa',
            'email' => 'pwa_'.uniqid().'@test.tg',
            'password' => Hash::make('secret123'),
            'is_active' => true,
        ]);
        $user->assignRole(Role::where('name', $roleName)->firstOrFail());

        return $user;
    }

    public function test_manifest_is_served_and_valid(): void
    {
        // Les fichiers public/ sont servis par le serveur web, pas par
        // le routeur : en test on vérifie le fichier directement.
        $path = public_path('manifest.webmanifest');
        $this->assertFileExists($path);

        $manifest = json_decode(file_get_contents($path), true);
        $this->assertSame('TogoPatrim', $manifest['short_name']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertNotEmpty($manifest['icons']);
        $this->assertSame('#0f766e', $manifest['theme_color']);
        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }
    }

    public function test_service_worker_and_core_are_served(): void
    {
        $swPath = public_path('sw.js');
        $this->assertFileExists($swPath);
        $sw = file_get_contents($swPath);
        $this->assertStringContainsString('importScripts', $sw);
        $this->assertStringContainsString('SET_SESSION', $sw);
        $this->assertStringContainsString('LOGOUT', $sw);
        // Pas de skipWaiting() : mise à jour différée (documenté)
        $this->assertStringNotContainsString('skipWaiting(', $sw);
        // Le SW importe la logique de cache partagée
        $this->assertStringContainsString("importScripts('/sw-core.js')", $sw);

        $corePath = public_path('sw-core.js');
        $this->assertFileExists($corePath);
        $content = file_get_contents($corePath);
        $this->assertStringContainsString('ALLOWED_PAGES', $content);
        // Garde-fous exigés : redirection, pathname, content-type
        $this->assertStringContainsString('response.redirected', $content);
        $this->assertStringContainsString('text/html', $content);
        $this->assertStringContainsString('resPath !== reqPath', $content);
    }

    public function test_offline_page_and_icons_are_served(): void
    {
        $offline = public_path('offline.html');
        $this->assertFileExists($offline);
        $this->assertStringContainsString('Mode hors ligne', file_get_contents($offline));

        foreach ([192, 512] as $size) {
            $icon = public_path("icons/icon-{$size}.png");
            $this->assertFileExists($icon);
            // Signature PNG
            $this->assertSame("\x89PNG", substr(file_get_contents($icon), 0, 4));
        }
    }

    public function test_authenticated_layout_registers_sw_with_session_message(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)->get('/dashboard');
        $response->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('rel="manifest"', $html);
        $this->assertStringContainsString("register('/sw.js')", $html);
        $this->assertStringContainsString('SET_SESSION', $html);
        $this->assertStringContainsString('LOGOUT', $html);
        // Jamais d'URL de SW versionnée par session
        $this->assertDoesNotMatchRegularExpression('#/sw\.js\?[^\'"]#', $html);
    }

    public function test_login_page_does_not_register_service_worker(): void
    {
        $response = $this->get('/login');
        $response->assertOk();
        $this->assertStringNotContainsString('serviceWorker', $response->getContent());
        $this->assertStringNotContainsString('manifest.webmanifest', $response->getContent());
    }

    public function test_whitelist_excludes_sensitive_paths(): void
    {
        $core = file_get_contents(public_path('sw-core.js'));

        // La whitelist ne doit pas couvrir login/logout/exports/admin
        foreach (['/login', '/logout', '/exports', '/admin', '/documents'] as $forbidden) {
            $this->assertStringNotContainsString("'".$forbidden, $core);
            $this->assertStringNotContainsString('"'.$forbidden, $core);
        }
    }
}
