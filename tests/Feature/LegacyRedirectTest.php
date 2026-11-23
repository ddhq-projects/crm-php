<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class LegacyRedirectTest extends TestCase
{
    public function test_old_admin_prefix_redirects_to_the_root_panel(): void
    {
        $this->get('/admin')->assertRedirect('/');
        $this->get('/admin/cases')->assertRedirect('/cases');
        $this->get('/admin/cases/12')->assertRedirect('/cases/12');
        $this->get('/admin/clients/4/edit')->assertRedirect('/clients/4/edit');
        $this->get('/admin/activity')->assertRedirect('/activity');
    }

    public function test_old_deal_links_redirect_to_cases(): void
    {
        $this->get('/deals')->assertRedirect('/cases');
        $this->get('/deals/create')->assertRedirect('/cases/create');
        $this->get('/deals/8')->assertRedirect('/cases/8');
        $this->get('/deals/8/edit')->assertRedirect('/cases/8/edit');
    }

    public function test_old_client_links_redirect_to_customers(): void
    {
        $this->get('/clients')->assertStatus(301)->assertRedirect('/customers');
        $this->get('/clients/create')->assertStatus(301)->assertRedirect('/customers/create');
        $this->get('/clients/4')->assertStatus(301)->assertRedirect('/customers/4');
        $this->get('/clients/4/edit')->assertStatus(301)->assertRedirect('/customers/4/edit');
    }

    public function test_panel_routes_own_the_former_legacy_addresses(): void
    {
        $this->get('/cases')->assertRedirect(route('filament.admin.auth.login'));
        $this->get('/customers')->assertRedirect(route('filament.admin.auth.login'));
        $this->get('/contacts')->assertRedirect(route('filament.admin.auth.login'));
        $this->get('/users')->assertRedirect('/settings/users');
        $this->get('/users/5')->assertRedirect('/settings/users/5/edit');
        $this->get('/plugins')->assertRedirect('/settings/plugins');
        $this->get('/activity')->assertRedirect('/settings/activity');
    }

    public function test_old_post_endpoints_are_not_preserved(): void
    {
        $this->post('/cases')->assertStatus(405);
    }
}
