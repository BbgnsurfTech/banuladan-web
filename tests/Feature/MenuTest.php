<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuTest extends TestCase
{
    use RefreshDatabase;

    /** @return list<string> the addresses in the menu, in their order */
    private function menu(?Role $role): array
    {
        $this->withoutVite();
        if ($role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
        }
        $page = $this->get($role ? '/how-to' : '/login')->assertOk()->getContent();
        $menu = substr($page, strpos($page, 'id="menu"'), strpos($page, '</header>') - strpos($page, 'id="menu"'));
        preg_match_all('/<a href="([^"]+)"/', $menu, $links);

        return $links[1];
    }

    public function test_a_visitor_sees_only_how_to_come_in(): void
    {
        $this->assertSame([route('login'), route('join')], $this->menu(null));
    }

    public function test_a_member_finds_every_open_page_once_and_no_work(): void
    {
        $menu = $this->menu(Role::Member);

        foreach (['tree', 'people', 'related', 'branches', 'news', 'market', 'records', 'ideas', 'me', 'books', 'how-to'] as $page) {
            $this->assertCount(1, array_keys($menu, route($page)), $page);
        }
        $this->assertNotContains(route('requests'), $menu);
        $this->assertNotContains(route('admin.overview'), $menu);
    }

    public function test_work_stands_in_the_menu_of_those_who_have_it(): void
    {
        $elder = $this->menu(Role::Elder);
        $this->assertContains(route('requests'), $elder);
        $this->assertNotContains(route('admin.overview'), $elder);

        $admin = $this->menu(Role::Admin);
        $this->assertContains(route('requests'), $admin);
        $this->assertContains(route('admin.overview'), $admin);
    }
}
