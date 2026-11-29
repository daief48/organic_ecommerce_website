<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Auth\KeepsThisDeviceSignedIn;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Shop\CheckoutController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    use KeepsThisDeviceSignedIn;

    public const ROLES = ['owner', 'manager', 'stock', 'delivery'];

    public function index()
    {
        $staff = User::whereIn('role', self::ROLES)->withCount('deliveries')->orderByDesc('is_active')->orderBy('id')->paginate(20);

        $stats = [
            'total' => User::whereIn('role', self::ROLES)->count(),
            'active' => User::whereIn('role', self::ROLES)->where('is_active', true)->count(),
            'riders' => User::where('role', 'delivery')->where('is_active', true)->count(),
        ];

        return view('admin.staff.index', compact('staff', 'stats'));
    }

    public function create()
    {
        return view('admin.staff.form', ['staff' => new User(['role' => 'delivery', 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        User::create($this->validated($request));

        return redirect()->route('admin.staff.index')->with('success', 'নতুন কর্মী যোগ করা হয়েছে।');
    }

    public function edit(User $staff)
    {
        $this->refuseCustomer($staff);

        $staff->loadCount('deliveries');

        return view('admin.staff.form', compact('staff'));
    }

    public function update(Request $request, User $staff)
    {
        $this->refuseCustomer($staff);
        $data = $this->validated($request, $staff);
        $losesAccess = $data['role'] !== $staff->role || ! $data['is_active'];

        if ($staff->is($request->user()) && $losesAccess) {
            return back()->withInput($request->except('password'))->with('error', 'নিজের ভূমিকা পরিবর্তন বা নিজেকে নিষ্ক্রিয় করা যাবে না।');
        }

        $saved = DB::transaction(function () use ($request, $staff, $data, $losesAccess) {
            if ($losesAccess && $this->isLastActiveOwner($staff)) {
                return false;
            }
            if (isset($data['password']) && $staff->is($request->user())) {
                $this->changeOwnPassword($request, $staff, $data);
            } else {
                // a password reset must also end "remember me" logins on other devices
                if (isset($data['password'])) {
                    $staff->forceFill(['remember_token' => Str::random(60)]);
                }
                $staff->update($data);
            }

            return true;
        });

        if (! $saved) {
            return back()->withInput($request->except('password'))->with('error', 'অন্তত একজন সক্রিয় মালিক থাকতে হবে।');
        }

        return redirect()->route('admin.staff.index')->with('success', 'কর্মীর তথ্য হালনাগাদ হয়েছে।');
    }

    public function destroy(Request $request, User $staff)
    {
        $this->refuseCustomer($staff);

        if ($staff->is($request->user())) {
            return back()->with('error', 'নিজের অ্যাকাউন্ট মুছে ফেলা যাবে না।');
        }
        // Deleting a rider would erase who delivered (or is delivering) their orders.
        if ($staff->deliveries()->exists()) {
            return back()->with('error', 'এই কর্মীর নামে ডেলিভারির হিসাব আছে। মুছে না ফেলে নিষ্ক্রিয় করুন।');
        }

        $deleted = DB::transaction(function () use ($staff) {
            if ($this->isLastActiveOwner($staff)) {
                return false;
            }

            return (bool) $staff->delete();
        });

        return $deleted
            ? redirect()->route('admin.staff.index')->with('success', 'কর্মী মুছে ফেলা হয়েছে।')
            : back()->with('error', 'অন্তত একজন সক্রিয় মালিক থাকতে হবে।');
    }

    private function refuseCustomer(User $user): void
    {
        abort_unless(in_array($user->role, self::ROLES, true), 403);
    }

    private function isLastActiveOwner(User $user): bool
    {
        if ($user->role !== 'owner' || ! $user->is_active) {
            return false;
        }

        return User::where('role', 'owner')->where('is_active', true)->whereKeyNot($user->id)->lockForUpdate()->get(['id'])->isEmpty();
    }

    private function validated(Request $request, ?User $staff = null): array
    {
        // Phone login only works when numbers are stored as 01XXXXXXXXX.
        $request->merge(['phone' => CheckoutController::normalisePhone($request->input('phone'))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:'.CheckoutController::PHONE_REGEX, Rule::unique('users', 'phone')->ignore($staff?->id)],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($staff?->id)],
            'role' => ['required', Rule::in(self::ROLES)],
            'address' => ['nullable', 'string', 'max:500'],
            'password' => [$staff ? 'nullable' : 'required', 'string', 'min:8', 'max:72'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'phone.regex' => 'সঠিক ১১ সংখ্যার মোবাইল নম্বর দিন (01XXXXXXXXX)।',
            'phone.unique' => 'এই মোবাইল নম্বরে আগে থেকেই একটি অ্যাকাউন্ট আছে।',
        ]);

        $data['is_active'] = $request->boolean('is_active');
        if (empty($data['password'])) {
            unset($data['password']);
        }

        return $data;
    }
}
