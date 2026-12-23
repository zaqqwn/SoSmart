<?php

namespace Database\Seeders;

use App\Models\Seller;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Realistic fixtures for local development.
 *
 * This is NOT reference data — categories are, and live in CategorySeeder,
 * which always runs. This class only runs outside production, because it
 * invents people and transactions that must never exist in a live database.
 *
 * Names and items match docs/web-prototype.html so screenshots line up
 * with the approved design.
 *
 * Items and past orders come from DemoMarketplace, which goes through the
 * real domain methods (Order::fromItem(), Payment::verify(), ...), so if the
 * seeder runs cleanly, those code paths work.
 */
class DevelopmentSeeder extends Seeder
{
    /** Every seeded account shares this password. Local development only. */
    private const PASSWORD = 'password';

    public function run(): void
    {
        // ------------------------------------------------------------------
        // People
        // ------------------------------------------------------------------
        $this->admin('Encik Rahman', 'rahman@uitm.edu.my', 'STAFF001');

        $aina   = $this->student('Aina Sofea', 'aina@student.uitm.edu.my', '2021456789', buyer: true, seller: true);
        // Since 19 December 2026 a student registers as Buy, Sell or Both and
        // can switch later. The demo people all chose Buy or Both.
        $danish = $this->student('Danish Haikal', 'danish@student.uitm.edu.my', '2021334455', buyer: true, seller: true);
        $mei    = $this->student('Mei Ling', 'meiling@student.uitm.edu.my', '2022112233', buyer: true, seller: true);
        $arif   = $this->student('Arif Iskandar', 'arif@student.uitm.edu.my', '2022998877', buyer: true);

        // A seller who is currently not taking work. She has a Transport
        // item, so urgent request targeting has someone to correctly skip.
        $farah = $this->student('Farah Nadia', 'farah@student.uitm.edu.my', '2021778899', buyer: true, seller: true);
        $farah->student->seller->update(['isAvailable' => false]);

        // An account that has registered but never verified its email, so the
        // unverified state is visible on the admin screens.
        $this->student('Nurul Izzah', 'nurul@student.uitm.edu.my', '2023556677', buyer: true, verified: false);

        $aina->student->buyer->update(['defaultLocation' => 'Kolej Mawar, Blok C']);
        $arif->student->buyer->update(['defaultLocation' => 'Kolej Melati, Blok A']);
        $aina->student->seller->update(['qrCodePath' => 'qr/aina-duitnow.png']);
        $danish->student->seller->update(['qrCodePath' => 'qr/danish-duitnow.png']);
        $mei->student->seller->update(['qrCodePath' => 'qr/meiling-duitnow.png']);
        // Farah's Transport item is orderable, so buyers need her QR to pay.
        $farah->student->seller->update(['qrCodePath' => 'qr/farah-duitnow.png']);

        // ------------------------------------------------------------------
        // Items and past orders: shared with `php artisan sosmart:reset-demo`
        // ------------------------------------------------------------------
        DemoMarketplace::seed();

        $this->drawPlaceholderMedia();
        $this->report();
    }

    // ----------------------------------------------------------------------
    // Helpers
    // ----------------------------------------------------------------------

    /**
     * Every qrCodePath written above names a file that does not exist yet
     * (DemoMarketplace draws its own receipts). Draw one for each, so no screen renders a broken image.
     *
     * Done in one pass at the end rather than beside each path, so adding a
     * seller or a payment later needs no extra call.
     */
    private function drawPlaceholderMedia(): void
    {
        foreach (Seller::with('user')->whereNotNull('qrCodePath')->get() as $seller) {
            // A designed QR card in demo-images (Farah's, 15 Dec 2026) beats the
            // drawn placeholder, so a buyer paying her sees a sharp, large code.
            $designed = __DIR__.'/demo-images/'.basename($seller->qrCodePath);
            if (is_file($designed) && ! Storage::disk('public')->exists($seller->qrCodePath)) {
                Storage::disk('public')->put($seller->qrCodePath, file_get_contents($designed));

                continue;
            }

            PlaceholderMedia::qr($seller->qrCodePath, $seller->user->userName);
        }
    }

    private function admin(string $name, string $email, string $staffId): User
    {
        $user = User::create(['userName' => $name, 'userEmail' => $email, 'userPass' => self::PASSWORD]);

        // role and accountStatus are guarded against mass assignment, so they
        // are set explicitly — the same way a controller would have to.
        $user->role              = 'admin';
        $user->accountStatus    = 'verified';
        $user->userVerifiedAt = now();
        $user->save();

        $user->admin()->create(['staffID' => $staffId]);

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
        $user = User::create(['userName' => $name, 'userEmail' => $email, 'userPass' => self::PASSWORD]);

        $user->accountStatus = $verified ? 'verified' : 'unverified';

        if ($verified) {
            $user->userVerifiedAt = now();
        }

        $user->save();

        $student = $user->student()->create(['matricNo' => $matric]);

        if ($buyer) {
            $student->buyer()->create([]);
        }

        if ($seller) {
            $student->seller()->create([]);
        }

        return $user->fresh();
    }

    private function report(): void
    {
        $this->command->newLine();
        $this->command->info('  Seeded accounts (log in with the ID) — password for all: '.self::PASSWORD);
        $this->command->newLine();

        // Login is by ID only (19 December 2026), so the ID a presenter types
        // is printed beside the name they know.
        foreach (User::with('student', 'admin')->orderBy('userID')->get() as $user) {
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
                '    %-16s %-12s %-10s %s',
                $user->userName,
                $user->student?->matricNo ?? $user->admin?->staffID ?? '-',
                $user->accountStatus,
                implode(' + ', $roles) ?: '-'
            ));
        }

        $this->command->newLine();
    }
}
