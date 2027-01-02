<?php

namespace Xpressengine\Plugins\Claim\Tests;

use Illuminate\Support\Str;
use Tests\Support\ApplicationUserTestCase;
use Xpressengine\Plugins\Claim\Models\ClaimLog;
use Xpressengine\User\Rating;

final class ClaimManagementTest extends ApplicationUserTestCase
{
    public function test_only_an_administrator_can_delete_the_selected_report(): void
    {
        $member = $this->user();
        $this->actingAs($member);
        $reports = [];
        foreach (['first', 'second'] as $key) {
            $target = (string) Str::uuid();
            $this->postJson(route('fixed.claim.store'), [
                'from' => 'board', 'targetId' => $target, 'shortCut' => '/board/'.$target,
            ])->assertOk()->assertJsonPath('invoked', true)->assertJsonPath('count', 1);
            $reports[$key] = ClaimLog::where('target_id', $target)->sole();
        }

        $url = route('manage.claim.claim.delete');
        $selected = ['id' => $reports['first']->getKey()];
        $this->postJson($url, $selected)->assertUnauthorized();
        $this->assertModelExists($reports['first']);
        $this->actingAs($this->user(Rating::SUPER));
        $this->get(route('manage.claim.claim.index'))->assertOk()->assertSee($reports['first']->short_cut);
        $this->postJson($url, ['id' => [$selected['id']]])->assertUnprocessable()->assertJsonValidationErrors('id');
        $this->postJson($url, $selected)->assertOk();
        $this->assertModelMissing($reports['first']);
        $this->postJson($url, $selected)->assertNotFound();
        $this->assertModelExists($reports['second']);
    }

    public function test_removed_settings_routes_do_not_reach_missing_actions(): void
    {
        $this->actingAs($this->user(Rating::SUPER));
        $this->get('/settings/claim/config')->assertNotFound();
        $this->get('/settings/claim/config/edit')->assertNotFound();
        $this->post('/settings/claim/config/update')->assertNotFound();
    }
}
