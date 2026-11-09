<?php

namespace Database\Seeders;

use App\Models\Broadcast;
use App\Models\BroadcastResponse;
use App\Models\Category;
use App\Models\Listing;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Realistic fixtures for local development.
 *
 * This is NOT reference data — categories are, and live in CategorySeeder,
 * which always runs. This class only runs outside production, because it
 * invents people and transactions that must never exist in a live database.
 *
 * Names and listings match docs/web-prototype.html so screenshots line up
 * with the approved design.
 *
 * Everything here goes through the real domain methods — Order::fromListing(),
 * Payment::verify(), BroadcastResponse::place() — so if the seeder runs
 * cleanly, those code paths work.
 */
class DevelopmentSeeder extends Seeder
{
    /** Every seeded account shares this password. Local development only. */
    private const PASSWORD = 'password';

    public function run(): void
    {
        $category = Category::pluck('id', 'slug');

        // ------------------------------------------------------------------
        // People
        // ------------------------------------------------------------------
        $this->admin('Encik Rahman', 'rahman@uitm.edu.my', 'STAFF001');

        $aina   = $this->student('Aina Sofea', 'aina@student.uitm.edu.my', '2021456789', buyer: true, seller: true);
        // Every verified student is a buyer from the moment they register, so
        // there is no such thing as a seller-only student. buyer: true on all
        // of them mirrors what RegisterController actually does.
        $danish = $this->student('Danish Haikal', 'danish@student.uitm.edu.my', '2021334455', buyer: true, seller: true);
        $mei    = $this->student('Mei Ling', 'meiling@student.uitm.edu.my', '2022112233', buyer: true, seller: true);
        $arif   = $this->student('Arif Iskandar', 'arif@student.uitm.edu.my', '2022998877', buyer: true);

        // A seller who is currently not taking work. She has a Transport
        // listing, so broadcast targeting has someone to correctly skip.
        $farah = $this->student('Farah Nadia', 'farah@student.uitm.edu.my', '2021778899', buyer: true, seller: true);
        $farah->student->seller->update(['is_available' => false]);

        // An account that has registered but never verified its email, so the
        // unverified state is visible on the admin screens.
        $this->student('Nurul Izzah', 'nurul@student.uitm.edu.my', '2023556677', buyer: true, verified: false);

        $aina->student->buyer->update(['default_delivery_location' => 'Kolej Mawar, Blok C']);
        $arif->student->buyer->update(['default_delivery_location' => 'Kolej Melati, Blok A']);
        $aina->student->seller->update(['qr_code_path' => 'qr/aina-duitnow.png']);
        $danish->student->seller->update(['qr_code_path' => 'qr/danish-duitnow.png']);
        $mei->student->seller->update(['qr_code_path' => 'qr/meiling-duitnow.png']);
        // Farah's Transport listing is orderable, so buyers need her QR to pay.
        $farah->student->seller->update(['qr_code_path' => 'qr/farah-duitnow.png']);

        // ------------------------------------------------------------------
        // Listings
        // ------------------------------------------------------------------
        $nasiLemak = $this->listing($aina, $category['food-runner'], 'Nasi Lemak Run',
            'Cafeteria breakfast run, 8-10am on weekdays. Order the night before.', '5.00', 'per delivery');

        $breakfast = $this->listing($aina, $category['food-runner'], 'Breakfast Run',
            'Anything from the DK cafeteria. Message me your order.', '4.00', 'per delivery');

        $textbook = $this->listing($aina, $category['goods'], 'Used Textbook — Calculus I',
            'Second-hand, light pencil marks, no missing pages.', '65.00', null);

        $printing = $this->listing($danish, $category['printing'], 'Cheap Printing',
            'Black and white A4. Send the PDF, collect at Blok B.', '0.10', 'per page');

        $binding = $this->listing($danish, $category['printing'], 'Report Binding',
            'Comb binding with clear front cover. Same-day if before 4pm.', '3.50', 'per book');

        $campusRide = $this->listing($mei, $category['transport'], 'Campus Ride',
            'Car transport from UiTM to nearby destinations.', '10.00', 'per trip');
        $rideOptions = $campusRide->options()->createMany([
            ['name' => 'UiTM to Merlimau', 'price' => '10.00'],
            ['name' => 'UiTM to Melaka Sentral', 'price' => '40.00'],
        ]);

        $ktmRun = $this->listing($mei, $category['transport'], 'KTM Station Drop-off',
            'Car ride to the KTM station. Boot space for one large bag.', '12.00', 'per trip');

        // A listing the seller has withdrawn without deleting.
        $this->listing($danish, $category['printing'], 'Poster Printing A2',
            'Large format colour. Currently out of ink.', '15.00', 'per poster')
            ->markUnavailable();

        // Belongs to a seller who is not currently available, so it should not
        // appear in broadcast targeting even though the category matches.
        $this->listing($farah, $category['transport'], 'Weekend Airport Run',
            'KLIA and KLIA2 drop-off. Book a day ahead.', '65.00', 'per trip');

        // ------------------------------------------------------------------
        // Orders — one in every state the lifecycle allows
        // ------------------------------------------------------------------

        // pending: placed, seller has not answered yet
        Order::fromListing($arif->student->buyer, $nasiLemak, 2, 'No sambal please');

        // accepted: seller agreed, buyer has not paid
        $awaitingPayment = Order::fromListing($arif->student->buyer, $printing, 40, 'Assignment 2, single sided');
        $awaitingPayment->accept();

        // accepted with a receipt the seller has not checked yet
        $awaitingCheck = Order::fromListing($mei->student->buyer, $breakfast, 1, 'Roti canai and teh o ais');
        $awaitingCheck->accept();
        $awaitingCheck->payment()->create(['receipt_path' => 'receipts/meiling-breakfast.jpg']);

        // accepted with a rejected receipt — the buyer must upload again
        $rejected = Order::fromListing($arif->student->buyer, $binding, 1, 'FYP report, 2 copies');
        $rejected->accept();
        $rejected->payment()->create(['receipt_path' => 'receipts/arif-wrong-amount.jpg'])->reject();

        // in_progress: payment verified, seller is working
        $working = Order::fromListing($mei->student->buyer, $nasiLemak, 1, 'Extra egg');
        $working->accept();
        $working->payment()->create(['receipt_path' => 'receipts/meiling-nasilemak.jpg'])->verify();

        // delivered, waiting on the buyer to confirm
        $justDelivered = $this->paidOrder(
            $arif->student->buyer,
            $campusRide,
            1,
            'Pick up at the main gate',
            $rideOptions[0]->id
        );
        $justDelivered->markDelivered();

        // delivered over an hour ago — the auto-completion job should catch this
        $stale = $this->paidOrder($arif->student->buyer, $ktmRun, 1, 'Friday 6pm, one big bag');
        $stale->markDelivered();
        $stale->forceFill(['delivered_at' => now()->subMinutes(Order::AUTO_COMPLETE_AFTER_MINUTES + 15)])->save();

        // cancelled before any money moved
        $cancelled = Order::fromListing($mei->student->buyer, $textbook, 1, 'Is the CD included?');
        $cancelled->cancel();

        // completed and reviewed — these are what give sellers a rating
        $this->completedOrder($arif->student->buyer, $nasiLemak, 1, 5, 'Fast, and still warm. Will order again.');
        $this->completedOrder($mei->student->buyer, $nasiLemak, 2, 4, 'Good but arrived 15 minutes late.');
        $this->completedOrder($arif->student->buyer, $printing, 25, 5, 'Cheapest on campus and no queue.');
        $this->completedOrder($aina->student->buyer, $binding, 1, 3, 'Binding was fine, cover was scratched.');
        $this->completedOrder(
            $aina->student->buyer,
            $campusRide,
            1,
            5,
            'Quick and safe driver.',
            $rideOptions[1]->id
        );

        // ------------------------------------------------------------------
        // Broadcasts
        // ------------------------------------------------------------------

        // Live request with bids waiting — the flagship screen needs this.
        $live = Broadcast::raise(
            $arif->student->buyer,
            $category["transport"],
            "Need an urgent ride to KTM station, leaving in 15 minutes. Have one suitcase.",
            "15.00"
        );
        BroadcastResponse::place($live, $mei->student->seller->fresh(), '18.00', 'I can leave right now, car has boot space.');
        BroadcastResponse::place($live, $aina->student->seller, '14.00', 'Motorbike only, small bag would be fine.');

        // A request nobody answered before the deadline.
        $lapsed = Broadcast::raise(
            $arif->student->buyer,
            $category['food-runner'],
            'Anyone heading to the cafeteria in the next 5 minutes?'
        );
        $lapsed->forceFill(['expires_at' => now()->subMinutes(20)])->save();
        $lapsed->markExpired();

        // A request that was accepted and became a completed, reviewed order.
        $closed = Broadcast::raise(
            $mei->student->buyer,
            $category['printing'],
            'Need 30 pages printed before the 3pm submission.',
            '5.00'
        );
        $winning = BroadcastResponse::place($closed, $danish->student->seller, '4.00', 'Free now, 5 minutes to print.');
        $fromBroadcast = $winning->accept(1, 'Collecting from Blok B');
        $fromBroadcast->payment()->create(['receipt_path' => 'receipts/meiling-urgent-print.jpg'])->verify();
        $fromBroadcast->refresh();
        $fromBroadcast->markDelivered();
        $fromBroadcast->markReceived();
        $fromBroadcast->review()->create([
            'rating'      => 5,
            'review_text' => 'Answered within a minute and printed immediately. Saved my submission.',
        ]);

        $this->drawPlaceholderMedia();
        $this->report();
    }

    // ----------------------------------------------------------------------
    // Helpers
    // ----------------------------------------------------------------------

    /**
     * Every qr_code_path and receipt_path written above names a file that does
     * not exist yet. Draw one for each, so no screen renders a broken image.
     *
     * Done in one pass at the end rather than beside each path, so adding a
     * seller or a payment later needs no extra call.
     */
    private function drawPlaceholderMedia(): void
    {
        foreach (Seller::with('user')->whereNotNull('qr_code_path')->get() as $seller) {
            PlaceholderMedia::qr($seller->qr_code_path, $seller->user->name);
        }

        foreach (Payment::with('order.buyer.user')->get() as $payment) {
            PlaceholderMedia::receipt(
                $payment->receipt_path,
                $payment->order->buyer->user->name,
                $payment->order->total()
            );
        }
    }

    private function admin(string $name, string $email, string $staffId): User
    {
        $user = User::create(['name' => $name, 'email' => $email, 'password' => self::PASSWORD]);

        // role and account_status are guarded against mass assignment, so they
        // are set explicitly — the same way a controller would have to.
        $user->role              = 'admin';
        $user->account_status    = 'verified';
        $user->email_verified_at = now();
        $user->save();

        $user->admin()->create(['staff_id' => $staffId]);

        return $user;
    }

    private function student(
        string $name,
        string $email,
        string $matric,
        bool $buyer = false,
        bool $seller = false,
        bool $verified = true
    ): User {
        $user = User::create(['name' => $name, 'email' => $email, 'password' => self::PASSWORD]);

        $user->account_status = $verified ? 'verified' : 'unverified';

        if ($verified) {
            $user->email_verified_at = now();
        }

        $user->save();

        $student = $user->student()->create(['matric_no' => $matric]);

        if ($buyer) {
            $student->buyer()->create([]);
        }

        if ($seller) {
            $student->seller()->create([]);
        }

        return $user->fresh();
    }

    private function listing(User $owner, int $categoryId, string $title, string $description, string $price, ?string $unit): Listing
    {
        return $owner->student->seller->listings()->create([
            'category_id' => $categoryId,
            'title'       => $title,
            'description' => $description,
            'price'       => $price,
            'price_unit'  => $unit,
        ]);
    }

    /** Placed, accepted, paid and verified — so the order is in progress. */
    private function paidOrder(
        $buyer,
        Listing $listing,
        int $quantity,
        ?string $notes = null,
        ?int $listingOptionId = null
    ): Order
    {
        $order = Order::fromListing($buyer, $listing, $quantity, $notes, $listingOptionId);
        $order->accept();
        $order->payment()->create(['receipt_path' => 'receipts/seed-'.uniqid().'.jpg'])->verify();

        return $order->fresh();
    }

    /** The whole happy path, ending in a review. */
    private function completedOrder(
        $buyer,
        Listing $listing,
        int $quantity,
        int $rating,
        string $text,
        ?int $listingOptionId = null
    ): Order
    {
        $order = $this->paidOrder($buyer, $listing, $quantity, listingOptionId: $listingOptionId);
        $order->markDelivered();
        $order->markReceived();
        $order->review()->create(['rating' => $rating, 'review_text' => $text]);

        return $order->fresh();
    }

    private function report(): void
    {
        $this->command->newLine();
        $this->command->info('  Seeded accounts — password for all: '.self::PASSWORD);
        $this->command->newLine();

        foreach (User::orderBy('id')->get() as $user) {
            $roles = [];

            if ($user->isAdmin()) {
                $roles[] = 'admin';
            }

            if ($user->student?->isBuyer()) {
                $roles[] = 'buyer';
            }

            if ($user->student?->isSeller()) {
                $roles[] = 'seller';
            }

            $this->command->line(sprintf(
                '    %-30s %-10s %s',
                $user->email,
                $user->account_status,
                implode(' + ', $roles) ?: '-'
            ));
        }

        $this->command->newLine();
    }
}
