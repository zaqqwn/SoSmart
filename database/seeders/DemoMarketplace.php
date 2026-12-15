<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * The demo catalogue and a short trading history, for local development and the
 * final presentation. Used by DevelopmentSeeder (fresh install) and by
 * `php artisan sosmart:reset-demo` (wipe and refill an existing database).
 *
 * It only adds items and orders; it never creates people. Sellers and buyers are
 * the seeded students, found by email. Accounts registered by hand (for example
 * during a demo) are left with no orders, so they start clean.
 *
 * Every order goes through the real domain methods - fromItem, accept, verify,
 * markDelivered, markReceived - and is then back-dated so the admin dashboard has
 * a few weeks of history to chart.
 */
class DemoMarketplace
{
    /** Farah Nadia's items carry real photos (database/seeders/demo-images); the others keep the category icon. */
    private const PHOTO_DIR = __DIR__.'/demo-images';

    public static function seed(): array
    {
        $category = Category::pluck('categoryID', 'categorySlug');
        $people = User::with('student.buyer', 'student.seller')->get()->keyBy('userEmail');
        $who = fn (string $email) => $people[$email] ?? throw new \RuntimeException("Seeded account {$email} is missing.");

        $aina = $who('aina@student.uitm.edu.my');
        $danish = $who('danish@student.uitm.edu.my');
        $mei = $who('meiling@student.uitm.edu.my');
        $arif = $who('arif@student.uitm.edu.my');
        $farah = $who('farah@student.uitm.edu.my');

        // ------------------------------------------------------------------
        // Items. Written like the adverts students post in the UiTM Jasin
        // Telegram groups (15 December 2026): Melaka places, student prices,
        // COD to the kolej lobby, pickup at a hostel block. Prices with a
        // choice (sides of a page, destinations, toppings) are item options,
        // and the item price is the cheapest option so the card reads
        // "From RMx". No phone numbers or WhatsApp links: on SoSmart the
        // order itself is the way to reach the seller.
        // ------------------------------------------------------------------
        $cornflake = self::item($aina, $category['goods'], 'Cornflake Madu (66g)',
            'Honey cornflakes for long study nights and assignment weeks. Student-friendly price, limited stock. COD to your kolej lobby.', '3.50', 'per pack');
        $jagung = self::item($aina, $category['goods'], 'Jagung Cup (Sweet Corn)',
            'Sweet corn in a cup, fresh batch every Wednesday. Pre-order by Tuesday night. Melaka area only.', '4.00', 'per cup');
        $jagungCups = self::options($jagung, ['Butter' => '4.00', 'Cheese' => '4.50', 'Chocolate' => '4.50']);
        self::item($aina, $category['food-runner'], 'Pasar Malam Jasin Food Run',
            'I go to the pasar malam in Jasin town and bring back your satay, apam balik or air tebu. This is the runner fee; you pay for the food when I deliver. Put your list in the notes.', '3.00', 'per delivery');
        self::item($aina, $category['goods'], 'Calculus I Textbook (Used)',
            'Thomas\' Calculus, 14th edition. Light pencil notes, no missing pages. COD at the faculty or your kolej lobby.', '45.00', 'per book');
        self::item($aina, $category['goods'], 'Gula Melaka Block (500g)',
            'Pure gula Melaka from a kampung in Jasin, for cendol, kuih or your morning coffee. COD to your kolej lobby.', '6.00', 'per block');

        $bwPrinting = self::item($danish, $category['printing'], 'Black and White A4 Printing',
            'Laser printing on 80gsm paper. Send your PDF in the notes and pick up at Gemala C. Pickup only.', '0.30', 'per page');
        $bwSides = self::options($bwPrinting, ['One-sided' => '0.30', 'Double-sided' => '0.40']);
        $binding = self::item($danish, $category['printing'], 'Report Comb Binding',
            'Comb binding with a clear front cover and card back. Same day if ordered before 4pm. Pick up at Gemala C.', '3.50', 'per book');
        // Paused by the seller, so the "Paused" state is visible on Selling.
        self::item($danish, $category['printing'], 'A2 Poster Printing',
            'Full-colour A2 posters for club events and presentations. Paused while I restock ink.', '15.00', 'per poster')
            ->markUnavailable();
        self::item($danish, $category['printing'], 'A4 Laminating',
            'Thick glossy laminating for name tags, timetables and certificates. Pick up at Gemala C.', '1.00', 'per sheet');

        $grab = self::item($mei, $category['transport'], 'Student Grab from UiTM Jasin',
            'Brown Proton Persona, up to 3 passengers, weekdays and weekends. Other destinations on request.', '10.00', 'per trip');
        $grabTo = self::options($grab, [
            'Merlimau' => '10.00',
            'Terminal Merlimau' => '12.00',
            'Jasin town' => '15.00',
            'Melaka Sentral / AEON Bandaraya' => '28.00',
            'Muar Sentral' => '30.00',
            'Klebang' => '40.00',
        ]);
        $station = self::item($mei, $category['transport'], 'Pulau Sebang (Tampin) Station Drop-off',
            'For the ETS and KTM Komuter at Pulau Sebang/Tampin. Boot space for one large bag. Book at least two hours ahead.', '35.00', 'per trip');
        self::item($mei, $category['food-runner'], 'Asam Pedas Melaka Lunch Run',
            'Asam pedas ikan pari or ayam from the stall in Jasin town, delivered 12pm to 2pm. Runner fee only; you pay for the food when I deliver.', '4.00', 'per delivery');
        $keychain = self::item($mei, $category['goods'], 'Mini F1 Car Brick Keychain',
            'Clearing stock: 8 pieces left. A small brick-built F1 car on a keychain. First come, first served.', '35.00', 'per piece');
        self::options($keychain, ['Red' => '35.00', 'Silver' => '35.00', 'Papaya orange' => '35.00', 'Navy blue' => '35.00']);

        $farahNasi = self::item($farah, $category['goods'], 'Homemade Nasi Lemak Bungkus',
            'Nasi lemak with sambal, egg, ikan bilis and peanuts, wrapped in banana leaf. Pre-order by 10pm for pickup at 7am.', '3.50', 'per bungkus', 'nasi-lemak.jpg');
        $pens = self::item($farah, $category['goods'], 'Ballpoint Pens (Pack of 3)',
            'Smooth 0.7mm ballpoint pens, blue ink. Good for exams and note-taking.', '2.50', 'per pack', 'pens.jpg');
        $colour = self::item($farah, $category['printing'], 'Colour A4 Printing',
            'Colour laser printing for slides, posters and assignments. Pickup only.', '0.40', 'per page', 'printing.jpg');
        self::options($colour, ['One-sided' => '0.40', 'Double-sided' => '0.50', 'Full colour page' => '0.60']);
        self::item($farah, $category['food-runner'], 'Roti Canai Supper Run',
            'Roti canai, Maggi goreng or teh tarik from the mamak in Jasin town, 9pm to 11pm. Runner fee only.', '3.00', 'per delivery', 'roti-canai.jpg');
        self::item($farah, $category['transport'], 'Weekend Airport Run (KLIA/KLIA2)',
            'From UiTM Jasin to KLIA or KLIA2 on Saturdays and Sundays, about two hours. Book at least a day ahead.', '90.00', 'per trip', 'airport-car.jpg');

        // ------------------------------------------------------------------
        // Past orders: completed, most of them reviewed. Only seeded students
        // trade with each other; nobody buys their own item.
        // [buyer, item, qty, days ago, rating|null, review, option|null]
        // Some days share orders, so the dashboard's 14-day chart has a shape.
        // ------------------------------------------------------------------
        $history = [
            [$arif,   $bwPrinting, 30, 20, 5, 'Printed before my 9am class. Very cheap.', $bwSides['One-sided']],
            [$aina,   $bwPrinting, 12, 17, 5, 'Clean prints, ready in an hour.', $bwSides['Double-sided']],
            [$mei,    $bwPrinting, 50, 9,  4, 'Good quality, a few pages slightly faded.', $bwSides['One-sided']],
            [$farah,  $bwPrinting, 20, 4,  5, 'Fast and reliable as always.', $bwSides['Double-sided']],
            [$arif,   $farahNasi,  2,  15, 5, 'Sambal is really good. Will order again.'],
            [$danish, $farahNasi,  1,  11, 4, 'Tasty, but the egg was a bit small.'],
            [$mei,    $farahNasi,  3,  4,  5, 'Still warm at 7am. Best breakfast in Jasin.'],
            [$arif,   $grab,       1,  13, 5, 'Safe driver, reached Merlimau on time.', $grabTo['Merlimau']],
            [$aina,   $grab,       1,  8,  4, 'Comfortable ride to Melaka Sentral.', $grabTo['Melaka Sentral / AEON Bandaraya']],
            [$danish, $jagung,     2,  8,  4, 'Sweet and still warm. Cheese is the best.', $jagungCups['Cheese']],
            [$farah,  $cornflake,  3,  2,  null, null],
            [$aina,   $pens,       2,  4,  5, 'Writes smoothly, good price.'],
            [$arif,   $station,    1,  2,  4, 'Made my ETS on time and helped with my bag.'],
            [$aina,   $binding,    1,  1,  null, null],
        ];

        foreach ($history as $row) {
            [$buyerUser, $item, $qty, $daysAgo, $rating, $text] = $row;
            self::completedOrder($buyerUser, $item, $qty, $daysAgo, $rating, $text, $row[6] ?? null);
        }

        self::drawReceipts();

        return ['items' => Item::count(), 'orders' => Order::count()];
    }

    private static function item(User $owner, int $categoryId, string $title, string $desc, string $price, ?string $unit, ?string $photo = null): Item
    {
        $image = null;
        if ($photo) {
            $image = 'items/demo-'.$photo;
            Storage::disk('public')->put($image, file_get_contents(self::PHOTO_DIR.'/'.$photo));
        }

        return $owner->student->seller->items()->create([
            'categoryID' => $categoryId,
            'itemTitle' => $title,
            'itemDesc' => $desc,
            'itemPrice' => $price,
            'itemPriceUnit' => $unit,
            'itemImage' => $image,
        ]);
    }

    /** @return array<string, int> option name => itemOptionID */
    private static function options(Item $item, array $prices): array
    {
        $ids = [];
        foreach ($prices as $name => $price) {
            $ids[$name] = $item->options()->create(['optionName' => $name, 'optionPrice' => $price])->itemOptionID;
        }

        return $ids;
    }

    /** The whole happy path, then back-dated so the history spans a few weeks. */
    private static function completedOrder(User $buyer, Item $item, int $qty, int $daysAgo, ?int $rating, ?string $text, ?int $optionId): void
    {
        $order = Order::fromItem($buyer->student->buyer, $item, $qty, null, $optionId);
        $order->accept();
        $payment = $order->payment()->create(['receiptPath' => 'receipts/demo-'.$order->orderID.'.jpg']);
        $payment->verify();
        $order->refresh();
        $order->markDelivered();
        $order->markReceived();

        $placed = Carbon::now()->subDays($daysAgo)->setTime(9 + ($order->orderID % 9), ($order->orderID * 7) % 60);
        $order->forceFill(['orderDate' => $placed, 'orderDeliveredAt' => $placed->copy()->addHours(2)])->save();
        $payment->forceFill(['paymentVerifiedAt' => $placed->copy()->addMinutes(25)])->save();

        if ($rating) {
            $review = $order->review()->create(['reviewRating' => $rating, 'reviewDesc' => $text]);
            $review->forceFill(['reviewDate' => $placed->copy()->addHours(3)])->save();
        }
    }

    private static function drawReceipts(): void
    {
        foreach (Payment::with('order.buyer.user')->get() as $payment) {
            PlaceholderMedia::receipt($payment->receiptPath, $payment->order->buyer->user->userName, $payment->order->total());
        }
    }
}
