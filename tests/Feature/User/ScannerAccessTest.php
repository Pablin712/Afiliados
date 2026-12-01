<?php

namespace Tests\Feature\User;

use App\Models\Membership;
use App\Models\MembershipType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Scanners are free: every member gets them, whatever their membership and
 * however long ago they signed up.
 */
class ScannerAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_free_member_sees_the_scanner_button(): void
    {
        $this->actingAs($this->freeMember())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('scanners.deriv.redirect'), false)
            ->assertSee("openScannerDownloadModal('weltrade')", false);
    }

    public function test_a_free_member_downloads_a_scanner(): void
    {
        Storage::fake('public');
        config(['scanners.distribution_mode' => 'precompiled']);
        foreach (['BOOM', 'CRASH', 'GAINX', 'PAINX'] as $pattern) {
            Storage::disk('public')->put("scanners-bin/AET{$pattern}.ex5", 'compiled-'.$pattern);
        }

        $member = $this->freeMember();

        $downloads = $this->actingAs($member)
            ->postJson(route('scanners.prepare'), ['broker' => 'weltrade', 'account_id' => '12345678'])
            ->assertOk()
            ->json('downloads');

        $gainx = collect($downloads)->firstWhere('pattern', 'GAINX');
        $this->assertNotNull($gainx);

        $response = $this->actingAs($member)->get($gainx['url']);

        $response->assertOk();
        $this->assertSame('compiled-GAINX', $response->streamedContent());
    }

    public function test_a_free_member_opens_the_deriv_scanner_long_after_signing_up(): void
    {
        Http::fake();

        $member = $this->freeMember();
        $member->forceFill(['created_at' => now()->subMonths(3)])->save();

        $this->actingAs($member)
            ->get(route('scanners.deriv.redirect'))
            ->assertRedirect('https://xquant.marketview.club');
    }

    private function freeMember(): User
    {
        $user = User::factory()->create(['phone' => '+593940000001']);
        $user->assignRole(Role::findOrCreate('user', 'web'));

        Membership::query()->create([
            'user_id' => $user->id,
            'membership_type_id' => MembershipType::query()->firstOrCreate(
                ['name' => 'free'],
                ['affiliates_required' => 0, 'cost' => 0, 'profit' => 0],
            )->id,
            'status' => 'free',
            'started_at' => now(),
            'expires_at' => null,
        ]);

        return $user;
    }
}
