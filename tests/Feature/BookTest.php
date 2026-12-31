<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Marriage;
use App\Models\ParentLink;
use App\Models\Person;
use App\Models\User;
use App\Support\Kinship;
use App\Support\Report\Book;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookTest extends TestCase
{
    use RefreshDatabase;

    private function person(int $no, string $name, string $sex, ?Person ...$parents): Person
    {
        $person = Person::create(['record_no' => $no, 'name' => $name, 'sex' => $sex, 'position' => $no]);
        foreach (array_filter($parents) as $parent) {
            ParentLink::create(['child_id' => $person->id, 'parent_id' => $parent->id, 'role' => $parent->sex === 'm' ? 'father' : 'mother']);
        }

        return $person;
    }

    public function test_the_book_numbers_a_house_once_and_keeps_hidden_names_hidden(): void
    {
        $this->withoutVite();
        $old = $this->person(1, 'Audu', 'm');
        $head = $this->person(2, 'Musa', 'm', $old);
        $bala = $this->person(3, 'Bala', 'm', $head);
        $ladi = $this->person(4, 'Ladi', 'f', $head);
        $asabe = $this->person(5, 'Asabe', 'f');
        Marriage::between($bala, $ladi);
        Marriage::between($head, $asabe);
        $kande = $this->person(6, 'Kande', 'f', $bala, $ladi);
        $secret = $this->person(7, 'Sirri', 'm', $bala);
        $secret->update(['name_hidden' => true]);

        $user = User::factory()->create();
        $user->forceFill(['role' => Role::Admin])->save();
        $this->actingAs($user);
        $book = (new Book(app(Kinship::class), $head))->contents();
        $this->assertSame(['Audu'], $book['intro']['line']);
        $this->assertSame([5, 3], [$book['intro']['names'], $book['intro']['generations']]);
        $this->assertSame(['', '1', '2'], array_column($book['families'], 'number'));
        $this->assertSame(['Asabe'], $book['families'][0]['spouses']);
        $this->assertSame(['Ladi (2)'], $book['families'][1]['spouses']);
        $this->assertSame(['1.1', '1.2'], array_column($book['families'][1]['children'], 'number'));
        $this->assertSame('Mother: Ladi', $book['families'][1]['children'][0]['other']);
        $this->assertSame(['1.1'], array_column($book['families'][2]['children'], 'number'), 'a child of cousins has one number');
        $this->assertSame([['Bala', '1'], ['Kande', '1.1'], ['Ladi', '2']], $book['index']);
        // Even for an administrator, who sees the name on the site.
        $this->assertStringNotContainsString('Sirri', json_encode($book));

        foreach (['en', 'ha-Arab'] as $locale) {
            $user->update(['locale' => $locale]);
            $file = $this->get('/branches/2/book?large=1')->assertOk()->assertHeader('Content-Type', 'application/pdf')->getContent();
            $this->assertStringStartsWith('%PDF', $file);
        }
        $this->get('/branches/2')->assertOk()->assertSee('/branches/2/book');
        $this->get('/branches/6/book')->assertNotFound();
        auth()->logout();
        $this->get('/branches/2/book')->assertRedirect('/login');
    }
}
