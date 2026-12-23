<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * UC03 View Profile - edit()
 * UC04 Edit Profile - updateDetails()
 * UC05 Change Password - updatePassword()
 * UC06 Upload DuitNow QR - updateQr()
 * UC07 Update Urgent Request Availability - updateAvailability()
 *
 * Four separate forms on one page, each posting to its own action. One giant
 * form would mean a failed password change also discarding an edited name,
 * and every submit re-validating fields the student never touched.
 */
class ProfileController extends Controller
{
    /** 2MB. A phone screenshot of a DuitNow QR is well under this. */
    private const MAX_QR_KILOBYTES = 2048;

    // --- THE PROFILE PAGE ---
    public function edit(Request $request): View
    {
        $student = $this->studentOrFail($request);
        $seller  = $student->seller;

        return view('profile.edit', [
            'user'    => $request->user(),
            'student' => $student,
            // Either may be null: a student who has never bought or never
            // sold has no row for that role yet.
            'buyer'   => $student->buyer,
            'seller'  => $seller,

            // The trader card at the top of the page: how many items are
            // live and the rating, both worked out now (never stored), for
            // sellers only. Three small queries, on this one page.
            'liveItems' => $seller ? $seller->items()->available()->count() : 0,
            'rating'       => $seller?->averageRating(),
            'reviewCount'  => $seller ? $seller->reviewCount() : 0,

            // The Buying and Selling switches, with the reason a switch is
            // stuck (unfinished order, last role) shown under it.
            'buying'            => $student->activeBuyer() !== null,
            'selling'           => $student->activeSeller() !== null,
            'stopBuyingReason'  => $student->activeBuyer() ? $student->stopBuyingBlockReason() : null,
            'stopSellingReason' => $student->activeSeller() ? $student->stopSellingBlockReason() : null,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Your details
    |--------------------------------------------------------------------------
    */

    public function updateDetails(Request $request): RedirectResponse
    {
        $student = $this->studentOrFail($request);

        /*
         | Name only. Email and matric number are deliberately absent:
         |
         |   email      - proved by OTP at registration. Changing it would mean
         |                repeating UC01's email check, which this use case
         |                does not cover.
         |   matricNo  - issued by the university, not chosen by the student.
         |
         | Neither appears here, and neither is in any $fillable, so a hand
         | edited form cannot change them either.
         */
        $validated = $request->validate(
            [
                'userName'                  => ['required', 'string', 'max:255', 'regex:/^[\pL\pM\s.\'\/-]+$/u'],
                'defaultLocation' => ['nullable', 'string', 'max:255'],
                'deliveryNotes'            => ['nullable', 'string', 'max:500'],
            ],
            [
                'userName.regex' => 'A name cannot contain numbers.',
            ]
        );

        $request->user()->update(['userName' => $validated['userName']]);

        // A delivery address is a buyer's detail, so saving one makes the
        // student a buyer if they somehow were not one already.
        $student->asBuyer()->update([
            'defaultLocation' => $validated['defaultLocation'] ?? null,
            'deliveryNotes'            => $validated['deliveryNotes'] ?? null,
        ]);

        return back()->with('status', 'Your details have been saved.');
    }

    /*
    |--------------------------------------------------------------------------
    | Password
    |--------------------------------------------------------------------------
    */

    public function updatePassword(Request $request): RedirectResponse
    {
        /*
         | current_password is a Laravel rule that checks the value against the
         | signed-in user's stored hash. It matters because a session left open
         | on a shared campus machine would otherwise let a passer-by set a new
         | password and take the account.
         */
        $validated = $request->validate(
            [
                'current_password' => ['required', 'current_password'],
                'userPass'         => ['required', 'confirmed', 'min:8', 'regex:/[A-Za-z]/', 'regex:/[0-9]/'],
            ],
            [
                'current_password.current_password' => 'That is not your current password.',
                'userPass.min'                      => 'Your password must be at least 8 characters.',
                'userPass.regex'                    => 'Your password must contain both letters and numbers.',
            ]
        );

        // The 'hashed' cast on User hashes this on the way in.
        $request->user()->update(['userPass' => $validated['userPass']]);

        return back()->with('status', 'Your password has been changed.');
    }

    /*
    |--------------------------------------------------------------------------
    | Selling
    |--------------------------------------------------------------------------
    */

    /**
     * Upload or replace the DuitNow QR.
     *
     * This is what usually makes a student a seller: the QR has to be on file
     * before an item can be published, because a buyer pays by scanning it.
     */
    public function updateQr(Request $request): RedirectResponse
    {
        /*
         | 'image' checks the actual file contents, not the name. A file called
         | payload.png that is really a PHP script fails here.
         |
         | The extension list is a second, narrower gate, and max: caps the
         | size so an upload cannot fill the disk.
         */
        $request->validate(self::qrRules(), self::qrMessages());

        $seller = $this->studentOrFail($request)->asSeller();

        if (! $seller->replaceQr($request->file('qr_code'))) {
            return back()->with('problem', 'Your QR was not saved. Choose the image again and upload it.');
        }

        return back()->with('status', 'Your DuitNow QR has been saved. You can publish items now.');
    }

    /**
     * Turn urgent requests on or off.
     *
     * This governs urgent request targeting ONLY. Turning it off does not hide the
     * seller's items — they are still open for normal trade. A seller who
     * wants to stop selling altogether marks their items unavailable.
     */
    public function updateAvailability(Request $request): RedirectResponse
    {
        $seller = $this->studentOrFail($request)->seller;

        if ($seller === null) {
            return back()->with('problem', 'Upload your DuitNow QR first.');
        }

        // boolean() copes with an unchecked box, which sends nothing at all.
        $seller->update(['isAvailable' => $request->boolean('isAvailable')]);

        return back()->with('status', $seller->isAvailable
            ? 'You are now receiving urgent requests.'
            : 'You will not be sent urgent requests.');
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    /** Null only for an administrator, who has no students row. */
    private function studentOrFail(Request $request): Student
    {
        $student = $request->user()->student;

        abort_if($student === null, 403, 'Only student accounts have a marketplace profile.');

        return $student;
    }

    /**
     * The DuitNow QR upload rules, shared with the Set up selling step.
     *
     * 'image' checks the actual file contents, not the name. A file called
     * payload.png that is really a PHP script fails here. The extension list
     * is a second, narrower gate, and max: caps the size so an upload cannot
     * fill the disk.
     */
    public static function qrRules(): array
    {
        return ['qr_code' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:'.self::MAX_QR_KILOBYTES]];
    }

    public static function qrMessages(): array
    {
        return [
            'qr_code.required' => 'Choose the image of your DuitNow QR first.',
            'qr_code.image'    => 'That file is not an image.',
            'qr_code.mimes'    => 'Save your QR as a JPG or PNG.',
            'qr_code.max'      => 'That image is larger than 2MB. A screenshot is usually much smaller.',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Roles: the Buying and Selling switches (19 December 2026)
    |--------------------------------------------------------------------------
    | Each POST flips one role. The rules (keep one role on, no unfinished
    | orders) live on Student, so the page and this action give one answer.
    */

    public function toggleBuying(Request $request): RedirectResponse
    {
        $student = $this->studentOrFail($request);

        if ($student->activeBuyer() === null) {
            $student->startBuying();

            return back()->with('status', 'Buying is on. You can order and post urgent requests.');
        }

        if ($reason = $student->stopBuyingBlockReason()) {
            return back()->with('problem', $reason);
        }

        $student->stopBuying();

        return back()->with('status', 'Buying is off. Your past orders are still here.');
    }

    public function toggleSelling(Request $request): RedirectResponse
    {
        $student = $this->studentOrFail($request);
        $seller  = $student->seller;

        if ($student->activeSeller() === null) {
            if ($seller?->qrCodePath === null) {
                return back()->with('problem', 'Add your DuitNow QR below to start selling.');
            }

            $student->startSelling();

            return back()->with('status', 'Selling is on. Your items are back on the market.');
        }

        if ($reason = $student->stopSellingBlockReason()) {
            return back()->with('problem', $reason);
        }

        $student->stopSelling();

        return back()->with('status', 'Selling is off. Your items are hidden and you get no urgent requests.');
    }
}
