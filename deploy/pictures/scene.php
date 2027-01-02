<?php

/** Accounts, a request and a correction from the invented family, for the pictures of the How to page. Started by take.sh. */

use App\Enums\Employment;
use App\Enums\Role;
use App\Models\BookOrder;
use App\Models\ChangeRequest;
use App\Models\Claim;
use App\Models\Draft;
use App\Models\Idea;
use App\Models\JointBuy;
use App\Models\Opening;
use App\Models\Person;
use App\Models\Post;
use App\Models\Profile;
use App\Models\Shop;
use App\Models\User;
use App\Models\Want;
use App\Support\NameList;
use App\Support\Pictures;
use App\Support\Settings;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;

require __DIR__.'/../../vendor/autoload.php';
(require __DIR__.'/../../bootstrap/app.php')->make(Kernel::class)->bootstrap();

$person = fn (int $record) => Person::where('record_no', $record)->sole();
$account = function (string $name, ?int $record, Role $role) use ($person) {
    $user = new User(['name' => $name, 'email' => strtolower($name).'@example.com', 'password' => 'password']);
    $user->role = $role;
    $user->forceFill(['email_verified_at' => now(), 'approved_at' => $record ? now() : null, 'person_id' => $record ? $person($record)->id : null])->save();

    return $user;
};

$account('Murtala', 9, Role::Custodian)->custodianOf()->create(['head_person_id' => $person(2)->id]);
$member = $account('Zainab', 8, Role::Member);
$tailor = $account('Hamza', 58, Role::Member);

// Folded cloth on a shelf, for the advert in the market.
$cloth = function (array $colours): string {
    $image = imagecreatetruecolor(800, 600);
    imagefill($image, 0, 0, imagecolorallocate($image, 0xEF, 0xE3, 0xD0));
    foreach ($colours as $at => [$r, $g, $b]) {
        $top = 520 - 96 * $at;
        imagefilledrectangle($image, 130 + 12 * ($at % 2), $top - 84, 670 - 12 * ($at % 2), $top, imagecolorallocate($image, $r, $g, $b));
        foreach ([28, 56] as $fold) {
            imagefilledrectangle($image, 130 + 12 * ($at % 2), $top - $fold, 670 - 12 * ($at % 2), $top - $fold + 3, imagecolorallocate($image, (int) ($r * .75), (int) ($g * .75), (int) ($b * .75)));
        }
    }
    imagefilledrectangle($image, 0, 520, 800, 540, imagecolorallocate($image, 0x8A, 0x5A, 0x3C));
    imagejpeg($image, $file = tempnam(sys_get_temp_dir(), 'cloth'), 90);
    $name = Pictures::store(new UploadedFile($file, 'cloth.jpg', 'image/jpeg', null, true), 1200);
    unlink($file);

    return $name;
};
$shop = Shop::create(['user_id' => $tailor->id, 'name' => 'Example Tailoring', 'trade' => 'clothes', 'town' => 'Katsina', 'about' => 'Kaftans and babban riga, sewn to your measure.', 'whatsapp' => '0800 000 0000', 'phone' => '0800 000 0000',
    'picture' => $cloth([[0x0A, 0x67, 0x66], [0xD9, 0x8A, 0x5F], [0xC4, 0x20, 0x4B], [0x3C, 0x4F, 0x76]])]);
$shop->wares()->create(['kind' => 'product', 'name' => 'Kaftan', 'price' => '25,000', 'picture' => $cloth([[0x3C, 0x4F, 0x76], [0x0A, 0x67, 0x66], [0xE8, 0xC8, 0x6A]])]);
foreach ([['work', 'Tailor', 'crafts', 'Example Tailoring'], ['skill', 'Embroidery', 'crafts', null]] as [$kind, $name, $field, $place]) {
    $tailor->talents()->create(['kind' => $kind, 'name' => $name, 'field' => $field, 'place' => $place, 'town' => $place ? 'Katsina' : null, 'current' => $kind === 'work', 'audience' => 'members']);
}
$shop->praises()->create(['user_id' => $member->id, 'words' => 'Fine work, and ready on the day.']);
$want = Want::create(['user_id' => $member->id, 'title' => 'Kaftans for a wedding', 'trade' => 'clothes', 'town' => 'Katsina', 'about' => 'Six, all from the same cloth.']);
$want->offers()->create(['user_id' => $tailor->id, 'shop_id' => $shop->id, 'offer' => 'I can sew six in ten days, 22,000 each.']);
$buy = JointBuy::create(['user_id' => $tailor->id, 'title' => 'Rice from the mill', 'trade' => 'food', 'town' => 'Kano', 'about' => 'Pay when all bags are taken. I bring them to the old house.', 'unit' => '50 kg', 'target' => 10, 'price' => 62000, 'price_alone' => 75000,
    'ends_on' => now()->addDays(14)->format('Y-m-d'), 'whatsapp' => '+234 800 000 0000']);
$buy->shares()->create(['user_id' => $tailor->id, 'amount' => 4]);
Profile::create(['user_id' => $tailor->id, 'advises' => true, 'advice' => 'Tailoring']);
Opening::create(['user_id' => $tailor->id, 'kind' => 'training', 'title' => 'Sewing course', 'town' => 'Katsina', 'field' => 'crafts', 'about' => 'Three months, for beginners.']);
$account('Asmau', null, Role::Member)->forceFill(['approved_at' => now()])->save();

Claim::create(['user_id' => $account('Khalifa', null, Role::Member)->id, 'full_name' => 'Aliyu Khalifa', 'parents' => 'Idris, Talatu', 'grandparents' => 'Ishaq, Nasir']);
ChangeRequest::create(['person_id' => $person(7)->id, 'user_id' => $member->id, 'kind' => 'child', 'details' => ['name' => 'Bashir', 'sex' => 'm']]);

Cache::forever('updates.latest', ['version' => 'v2027.01.15.42', 'build' => 42, 'sha256' => str_repeat('0', 64), 'date' => '2027-01-15', 'php' => '8.3.0', 'changes' => [], 'checked_at' => now()->toIso8601String()]);

// Three shapes in an old brown photograph, for Family life.
$image = imagecreatetruecolor(800, 600);
imagefill($image, 0, 0, imagecolorallocate($image, 0xCF, 0xB9, 0x93));
imagefilledrectangle($image, 0, 440, 800, 600, imagecolorallocate($image, 0xA8, 0x8C, 0x64));
foreach ([[210, 0x6B], [400, 0x54], [590, 0x74]] as [$x, $dark]) {
    $brown = imagecolorallocate($image, $dark, (int) ($dark * .78), (int) ($dark * .55));
    imagefilledpolygon($image, [$x - 85, 540, $x - 45, 260, $x + 45, 260, $x + 85, 540], $brown);
    imagefilledellipse($image, $x, 210, 92, 108, $brown);
    imagefilledrectangle($image, $x - 40, 138, $x + 40, 178, imagecolorallocate($image, 0xEF, 0xE3, 0xD0));
}
imagejpeg($image, $file = tempnam(sys_get_temp_dir(), 'old'), 90);
$old = Pictures::store(new UploadedFile($file, 'old.jpg', 'image/jpeg', null, true), 1200);
unlink($file);
Post::create(['user_id' => $tailor->id, 'kind' => 'photograph', 'picture' => $old, 'texts' => [
    'en' => ['title' => 'At the old house', 'text' => 'Who are these three?'], 'ha' => ['title' => 'A tsohon gida', 'text' => 'Su wa ne waɗannan uku?'],
]])->people()->attach($person(2)->id, ['user_id' => $tailor->id]);

// A family list that was read, and waits for the member to look it over.
$row = fn (array $one) => NameList::row($one + ['sex' => 'm']);
Draft::create(['user_id' => $member->id, 'form' => 'list-'.$person(9)->id, 'data' => ['text' => '', 'note' => '', 'rows' => [
    'r1' => $row(['name' => 'Salisu', 'number' => '1']), 'r2' => $row(['name' => 'Kabiru', 'number' => '2']), 'r3' => $row(['name' => 'Kabiru', 'number' => '2']),
]]]);

// The buttons of the AI only show when a service is connected. Nothing is sent to it.
app(Settings::class)->put(['family.fund' => true, 'family.paystack.key' => 'sk_live_example', 'family.ai.service' => ['provider' => 'other', 'url' => 'http://127.0.0.1:9/v1', 'key' => 'example', 'model' => 'example']]);

// What members suggested for the site.
Idea::create(['user_id' => $tailor->id, 'title' => 'All birthdays of a month', 'text' => 'I would like to see all birthdays of a month on one page.'])->supporters()->attach($member->id);

// A family book that is paid, for the page with the books of this reader.
BookOrder::begin($member, $person(2))->forceFill(['by' => BookOrder::PAYSTACK, 'paid_at' => now(), 'until' => now()->addDays(30)])->save();

// Already asked, so that the questions do not stand in every picture.
foreach (User::whereNotNull('person_id')->get() as $i => $user) {
    Profile::answerEmployment($user, Employment::cases()[$i % 5]);
}
Profile::query()->update(['in_book' => false]);
