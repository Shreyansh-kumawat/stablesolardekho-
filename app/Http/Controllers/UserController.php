<?php

namespace App\Http\Controllers;

use App\Mail\CpRegistrationEmail;
use App\Models\ChannelPartner;
use App\Models\ChannelPartnerRole;
use App\Models\Banner;
use App\Models\InstallationStory;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\InstallationVideo;
use App\Models\MyTeam;
use App\Models\OurInstallation;
use App\Models\Role;
use App\Models\SolarTeam;
use App\Models\User;
use App\Models\UserQuery;
use App\Models\UserRole;
use App\Models\UserSolarQuotation;
use App\Models\CpInterest;
use App\Models\CpOrder;
use App\Models\CpWalletTransaction;
use App\Models\CpProductInventory;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class UserController extends Controller
{

    public function CpInterest()
    {
        $states = $this->getStates();
        $cities = $this->getCities();

        $cpStatus = null;
        if (Auth::check()) {
            $user = Auth::user();
            if ($user->role_id == 4) {
                $cpStatus = 'partner';
            } else {
                $pendingInterest = CpInterest::where('user_id', $user->id)
                    ->whereIn('status', ['pending', 'approved'])
                    ->orderBy('created_at', 'desc')
                    ->first();
                if ($pendingInterest) {
                    $cpStatus = $pendingInterest->status;
                }
            }
        }

        return view('publicPages.channelPartnerEnrollment')
            ->with('states', $states)
            ->with('cities', $cities)
            ->with('cpStatus', $cpStatus);
    }

    public function QueryCpInterest(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'companyName' => 'required|string|max:255',
            'contactPerson' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'mobile' => 'required|string|size:10',
            'state' => 'required|string',
            'city' => 'required|string',
            'pin_code' => 'required|string|size:6',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        CpInterest::create([
            'user_id' => Auth::id(),
            'company_name' => $request->companyName,
            'contact_person' => $request->contactPerson,
            'email' => $request->email,
            'mobile' => $request->mobile,
            'state' => $request->state,
            'city' => $request->city,
            'pin_code' => $request->pin_code,
            'message' => $request->message,
        ]);

        return redirect()->back()->with('success', 'Your interest has been submitted! Our team will contact you soon.');
    }

    public function installationPartner()
    {
        $states = $this->getStates();
        $cities = $this->getCities();
        return view('publicPages.installationPartnerEnrollment')
            ->with('states', $states)
            ->with('cities', $cities);
    }

    public function ourTeam()
    {
        $teamMembers = SolarTeam::where('status', 1)
            ->orderByDesc('is_pinned')
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->get();
        return view('publicPages.solarTeam')->with('teamMembers', $teamMembers);
    }

    public function allInstallationPhotos()
    {
        $installations = InstallationStory::where('active_status', 1)
            ->orderBy('created_at', 'desc')
            ->get();

        return view('publicPages.installationPhotoVideo')->with('installations', $installations);
    }

    public function contactUs()
    {
        return view('publicPages.contactUs');
    }
    public function adminDashboard()
    {
        try {
            return view('Admin.adminDashboard');
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    public function dashBoardFunction()
    {
        $banners = Banner::active()->get();
        $categories = ProductCategory::withCount(['products' => fn($q) => $q->where('is_active', true)->inStock()])->orderBy('id', 'desc')->get();
        $featuredProducts = Product::featured()->with('category')->latest()->take(8)->get();
        $allProducts = Product::active()->with('category')->latest()->take(12)->get();
        $kits = Product::where('is_kit', true)->where('is_active', true)->with('category')->latest()->take(8)->get();

        return view('dashboard.index', compact('banners', 'categories', 'featuredProducts', 'allProducts', 'kits'));
    }

    public function masterAdminDashboard()
    {
        $totalCustomers  = User::where('role_id', 3)->count();
        $totalRevenue    = \App\Models\CustomerOrder::where('payment_status', 'paid')->sum('total_amount');
        $ordersToday     = \App\Models\CustomerOrder::whereDate('created_at', today())->count();
        $pendingOrders   = \App\Models\CustomerOrder::where('status', 'pending')->count();
        $totalProducts   = Product::count();
        $totalCPs        = \App\Models\ChannelPartner::count();

        $pendingCpOrders = 0;
        $cpInterestCount = 0;
        try {
            $pendingCpOrders = \App\Models\CpOrder::where('status', 'pending')->count();
            $cpInterestCount = \App\Models\CpInterest::where('status', 'pending')->count();
        } catch (\Exception $e) {}

        $monthlyRevenue = collect(range(5, 0))->map(function ($i) {
            $month = now()->subMonths($i);
            return [
                'label'   => $month->format('M Y'),
                'revenue' => \App\Models\CustomerOrder::where('payment_status', 'paid')
                    ->whereYear('created_at', $month->year)
                    ->whereMonth('created_at', $month->month)
                    ->sum('total_amount'),
            ];
        });

        $orderStatusCounts = \App\Models\CustomerOrder::selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        $topProducts = \App\Models\CustomerOrderItem::selectRaw('product_name, SUM(quantity) as total_qty, SUM(subtotal) as total_revenue')
            ->groupBy('product_name')
            ->orderByDesc('total_qty')
            ->limit(5)
            ->get();

        $recentOrders = \App\Models\CustomerOrder::with('user')->latest()->limit(5)->get();

        $recentCpOrders = collect();
        try {
            $recentCpOrders = \App\Models\CpOrder::with('channelPartner')->latest()->limit(5)->get();
        } catch (\Exception $e) {}

        return view('Admin.adminDashboard', compact(
            'totalCustomers', 'totalRevenue', 'ordersToday', 'pendingOrders',
            'totalProducts', 'totalCPs', 'pendingCpOrders', 'cpInterestCount',
            'monthlyRevenue', 'orderStatusCounts',
            'topProducts', 'recentOrders', 'recentCpOrders'
        ));
    }

    public function dashboard()
    {
        $user = Auth::user();
        $orders = \App\Models\CustomerOrder::where('user_id', $user->id)->latest()->take(5)->get();
        $totalOrders = \App\Models\CustomerOrder::where('user_id', $user->id)->count();
        $referralCode = \App\Models\ReferralCode::where('user_id', $user->id)->first();
        $referralLeads = \App\Models\ReferralLead::where('referrer_id', $user->id)->latest()->take(5)->get();
        $totalReferrals = \App\Models\ReferralLead::where('referrer_id', $user->id)->count();
        $cashbacks = \App\Models\CashbackTransaction::where('referrer_id', $user->id)->get();
        $totalEarned = $cashbacks->where('status', 'paid')->sum('cashback_amount');
        $pendingCashback = $cashbacks->whereIn('status', ['pending', 'approved'])->sum('cashback_amount');

        $successfulReferrals = $cashbacks->whereIn('status', ['pending', 'approved', 'paid'])->count();
        $slabPath = storage_path('app/referral_slabs.json');
        $slabs = file_exists($slabPath) ? (json_decode(file_get_contents($slabPath), true) ?: []) : [];
        if (empty($slabs)) {
            $slabs = [['min'=>1,'max'=>3,'percentage'=>5],['min'=>4,'max'=>7,'percentage'=>6],['min'=>8,'max'=>12,'percentage'=>7],['min'=>13,'max'=>999,'percentage'=>8]];
        }
        $nextCount = $successfulReferrals + 1;
        $currentSlabPct = $slabs[count($slabs) - 1]['percentage'] ?? 5;
        foreach ($slabs as $slab) {
            if ($nextCount >= $slab['min'] && $nextCount <= $slab['max']) {
                $currentSlabPct = $slab['percentage'];
                break;
            }
        }

        return view('user.dashboard', compact('user', 'orders', 'totalOrders', 'referralCode', 'referralLeads', 'totalReferrals', 'totalEarned', 'pendingCashback', 'successfulReferrals', 'currentSlabPct', 'slabs'));
    }

    public function sendPasswordOtp()
    {
        $user = Auth::user();
        $mobile = \App\Services\SmsOtp::normalize($user->mobile_number);
        if (!$mobile) {
            return response()->json(['error' => 'Please add a valid mobile number in My Account first. The code is sent to it by SMS.'], 422);
        }

        $otp = \App\Services\SmsOtp::generate();
        session(['password_otp' => $otp, 'password_otp_expires' => now()->addMinutes(10), 'password_otp_tries' => 0]);

        if (!\App\Services\SmsOtp::send($mobile, $otp)) {
            return response()->json(['error' => 'Could not send the SMS right now. Please try again in a minute.'], 500);
        }
        return response()->json(['success' => true, 'mobile' => \App\Services\SmsOtp::mask($mobile)]);
    }

    public function verifyPasswordOtp(Request $request)
    {
        $otp = $request->input('otp');
        $storedOtp = session('password_otp');
        $expires = session('password_otp_expires');

        if (!$storedOtp || !$expires || now()->gt($expires)) {
            return response()->json(['error' => 'Code expired. Please request a new one.'], 422);
        }
        if (!is_string($otp) || !hash_equals($storedOtp, $otp)) {
            $tries = session('password_otp_tries', 0) + 1;
            if ($tries >= 5) {
                session()->forget(['password_otp', 'password_otp_expires', 'password_otp_tries']);
                return response()->json(['error' => 'Too many wrong attempts. Please request a new code.'], 422);
            }
            session(['password_otp_tries' => $tries]);
            return response()->json(['error' => 'Invalid code. Please try again.'], 422);
        }
        session(['password_otp_verified' => true]);
        return response()->json(['success' => true]);
    }

    public function changePassword(Request $request)
    {
        if (!session('password_otp_verified')) {
            return response()->json(['error' => 'Please verify the code first.'], 422);
        }
        $password = $request->input('password');
        $confirmation = $request->input('password_confirmation');
        if (!$password || strlen($password) < 8) {
            return response()->json(['error' => 'Password must be at least 8 characters.'], 422);
        }
        if ($password !== $confirmation) {
            return response()->json(['error' => 'Passwords do not match.'], 422);
        }
        $user = Auth::user();
        $user->password = Hash::make($password);
        $user->save();
        session()->forget(['password_otp', 'password_otp_expires', 'password_otp_verified']);
        return response()->json(['success' => true]);
    }

    public function account()
    {
        return view('user.account');
    }

    public function updateAccount(Request $request)
    {
        $user = Auth::user();
        $request->validate([
            'name'          => 'required|string|max:255',
            'mobile_number' => 'nullable|string|max:20',
            'address'       => 'nullable|string',
            'state'         => 'nullable|string|max:100',
            'district'      => 'nullable|string|max:100',
            'city'          => 'nullable|string|max:100',
            'pincode'             => 'nullable|string|max:10',
            'bank_account_number' => 'nullable|string|max:30',
            'bank_ifsc'           => 'nullable|string|max:20',
            'bank_name'           => 'nullable|string|max:100',
            'bank_account_holder' => 'nullable|string|max:100',
            'password'            => 'nullable|min:8|confirmed',
        ]);

        $user->name                = $request->name;
        $user->mobile_number       = $request->mobile_number;
        $user->address             = $request->address;
        $user->state               = $request->state;
        $user->district            = $request->district;
        $user->city                = $request->city;
        $user->pincode             = $request->pincode;
        $user->bank_account_number = $request->bank_account_number;
        $user->bank_ifsc           = $request->bank_ifsc;
        $user->bank_name           = $request->bank_name;
        $user->bank_account_holder = $request->bank_account_holder;

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        $user->save();
        return back()->with('success', 'Account updated successfully.');
    }


    public function addNewUser()
    {
        $roles = Role::where('id', '!=', 1)->get();
        $cp_list = ChannelPartner::where('active_status', 1)->get();
        return view('Admin.userSetting.addNewUser')
            ->with('roles', $roles)
            ->with('cp_list', $cp_list);
    }

    public function storeNewUser(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'mobile' => 'nullable|string|max:20|unique:users,mobile_number',
            'password' => 'required|string|min:8|confirmed',
            'role_id' => 'required|exists:roles,id',
        ], [
            'email.unique' => 'This email is already registered.',
            'mobile.unique' => 'This mobile number is already registered.',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        try {
            $user = new User();
            $user->name = $request->input('name');
            $user->email = $request->input('email');
            $user->mobile_number = $request->input('mobile');
            $user->password = Hash::make($request->input('password'));
            $user->role_id = $request->input('role_id');
            $user->cp_id = $request->input('cp_id') ?? null; // Set cp_id if provided, otherwise set to null
            $user->save();

            return redirect()->route('addNewUser')->with('success', 'New user added successfully.');
        } catch (Exception $e) {
            Log::error('Error adding new user: ' . $e->getMessage());
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function userList()
    {
        $users = User::with(['role', 'channelPartner'])
            ->where('role_id', '!=', 1)
            ->get();

        return view('Admin.userSetting.userList')->with('users', $users);
    }

    public function edit_user($id)
    {
        $user = User::findOrFail($id);
        $roles = Role::where('id', '!=', 1)->get();
        $cp_list = ChannelPartner::where('active_status', 1)->get();

        return view('Admin.userSetting.editUser')
            ->with('user', $user)
            ->with('roles', $roles)
            ->with('cp_list', $cp_list);
    }

    public function update_user(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $request->input('id'),
            'role_id' => 'required|exists:roles,id',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        try {
            $user = User::findOrFail($request->input('id'));
            $user->name = $request->input('name');
            $user->email = $request->input('email');
            $user->mobile_number = $request->input('mobile');
            $user->role_id = $request->input('role_id');
            $user->cp_id = $request->input('cp_id') ?? null; // Update cp_id if provided, otherwise set to null
            $user->save();

            return redirect()->route('edit_user', ['id' => $user->id])->with('success', 'User updated successfully.');
        } catch (Exception $e) {
            Log::error('Error updating user: ' . $e->getMessage());
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function addNewCp()
    {
        $cp_roles = ChannelPartnerRole::all();
        $states = $this->getStates();
        $cities = $this->getCities();

        return view('Admin.cpSetting.addNewCp')
            ->with('cp_roles', $cp_roles)
            ->with('states', $states)
            ->with('cities', $cities);
    }

    public function storeNewCp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'cp_name' => 'required|string|max:255',
            'cp_email' => 'required|string|email|max:255|unique:channel_partners,email',
            'mobile' => 'required|string|max:15',
            'role_id' => 'required|exists:channel_partner_roles,id',
            'state' => 'required|string|in:' . implode(',', $this->getStates()),
            'city' => 'required|string|in:' . implode(',', $this->getCities()),
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        try {
            $cp = new ChannelPartner();
            $cp->cp_name = $request->input('cp_name');
            $cp->contact_person = $request->input('contact_person');
            $cp->email = $request->input('cp_email');
            $cp->phone_number = $request->input('mobile');
            $cp->full_address = $request->input('full_address');
            $cp->city = $request->input('city');
            $cp->state = $request->input('state');
            $cp->zip_code = $request->input('pin_code');
            $cp->cp_role = $request->input('role_id');
            $cp->active_status = 1;
            $cp->save();

            $user = User::where('email', $cp->email)->first();
            if ($user) {
                $user->role_id = 4;
                $user->cp_id = $cp->id;
                $user->cp_permissions = ['new_request', 'view_requests', 'product_pricing', 'view_inventory'];
                $user->save();
            }

            return redirect()->route('cpList')->with('success', 'New Channel Partner "' . $cp->cp_name . '" added successfully.');
        } catch (Exception $e) {
            Log::error('Error adding new Channel Partner: ' . $e->getMessage());
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function makeUserCp(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'role_id' => 'required|exists:channel_partner_roles,id',
        ]);

        $user = User::findOrFail($request->user_id);

        if ($user->role_id == 4 && $user->cp_id) {
            return response()->json(['success' => false, 'message' => 'This user is already a Channel Partner.'], 422);
        }

        $cp = new ChannelPartner();
        $cp->cp_name = $user->name;
        $cp->contact_person = $user->name;
        $cp->email = $user->email;
        $cp->phone_number = $user->mobile_number ?? '';
        $cp->cp_role = $request->role_id;
        $cp->active_status = 1;
        $cp->is_active = 1;
        $cp->save();

        $user->role_id = 4;
        $user->cp_id = $cp->id;
        $user->cp_permissions = ['new_request', 'view_requests', 'product_pricing', 'view_inventory'];
        $user->save();

        return response()->json(['success' => true, 'message' => $user->name . ' is now a Channel Partner.']);
    }

    public function cpDashboard()
    {
        try {
        $user = Auth::user();
        $cp = null;
        try { $cp = ChannelPartner::find($user->cp_id); } catch (\Exception $e) {}

        if (!$cp) {
            return redirect()->route('dashBoardFunction')->with('error', 'Channel Partner not found.');
        }

        try { $totalOrders = CpOrder::where('cp_id', $cp->id)->count(); } catch (\Exception $e) { $totalOrders = 0; }
        try { $pendingOrders = CpOrder::where('cp_id', $cp->id)->where('status', 'pending')->count(); } catch (\Exception $e) { $pendingOrders = 0; }
        try { $completedOrders = CpOrder::where('cp_id', $cp->id)->whereIn('status', ['completed', 'confirmed', 'delivered'])->count(); } catch (\Exception $e) { $completedOrders = 0; }
        try { $recentOrders = CpOrder::where('cp_id', $cp->id)->orderBy('created_at', 'desc')->take(5)->get(); } catch (\Exception $e) { $recentOrders = collect(); }
        try { $totalSpending = CpOrder::where('cp_id', $cp->id)->whereIn('status', ['completed', 'approved', 'confirmed', 'delivered'])->sum('grand_total'); } catch (\Exception $e) { $totalSpending = 0; }

        try {
            $existingCode = \App\Models\ReferralCode::where('user_id', $user->id)->first();
            if (!$existingCode) {
                $namePart = strtoupper(\Illuminate\Support\Str::substr(preg_replace('/[^a-zA-Z]/', '', $user->name), 0, 4));
                $code = $namePart . rand(1000, 9999);
                while (\App\Models\ReferralCode::where('code', $code)->exists()) {
                    $code = $namePart . rand(1000, 9999);
                }
                \App\Models\ReferralCode::create(['user_id' => $user->id, 'code' => $code]);
            }
        } catch (\Exception $e) {}

        return view('channelPartner.cpDashboard', compact(
            'cp', 'totalOrders', 'pendingOrders', 'completedOrders',
            'recentOrders', 'totalSpending'
        ));
        } catch (\Exception $e) {
            return redirect()->route('dashBoardFunction')->with('error', 'CP Dashboard error: ' . $e->getMessage());
        }
    }

    public function cpProfilePage()
    {
        $user = Auth::user();
        $cp = ChannelPartner::find($user->cp_id);
        if (!$cp) return redirect()->route('cpDashboard')->with('error', 'Channel Partner not found.');
        return view('channelPartner.cpProfile', compact('cp'));
    }

    public function cpProfileUpdate(Request $request)
    {
        $user = Auth::user();
        $cp = ChannelPartner::find($user->cp_id);
        if (!$cp) return redirect()->route('cpDashboard')->with('error', 'Channel Partner not found.');

        $request->validate([
            'contact_person' => 'required|string|max:255',
            'phone_number' => 'required|string|max:20',
            'email' => 'required|email|max:255',
            'full_address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'zip_code' => 'nullable|string|max:10',
        ]);

        $cp->update($request->only(['contact_person', 'phone_number', 'email', 'full_address', 'city', 'state', 'zip_code']));
        return redirect()->route('cpProfile')->with('success', 'Profile updated successfully.');
    }

    public function cpList()
    {
        $cp_list = ChannelPartner::with('role', 'associateUsers', 'wallet')->orderBy('created_at', 'desc')->get();
        $users = User::where('role_id', 3)->whereNull('cp_id')->orderBy('name')->get(['id', 'name', 'email', 'mobile_number']);
        $cp_roles = ChannelPartnerRole::all();
        return view('Admin.cpSetting.cpList', compact('cp_list', 'users', 'cp_roles'));
    }

    public function cpDetail($id)
    {
        $cp = ChannelPartner::with('role', 'associateUsers', 'wallet')->findOrFail($id);
        $orders = CpOrder::where('cp_id', $id)->orderBy('created_at', 'desc')->get();
        $walletTransactions = CpWalletTransaction::where('cp_id', $id)->orderBy('created_at', 'desc')->get();
        $inventory = CpProductInventory::where('cp_id', $id)->get();

        return view('Admin.cpSetting.cpDetail', compact('cp', 'orders', 'walletTransactions', 'inventory'));
    }

    public function edit_cp($id)
    {
        $cp = ChannelPartner::findOrFail($id);
        $cp_roles = ChannelPartnerRole::all();
        $states = $this->getStates();
        $cities = $this->getCities();

        return view('Admin.cpSetting.editCp')
            ->with('cp', $cp)
            ->with('cp_roles', $cp_roles)
            ->with('states', $states)
            ->with('cities', $cities);
    }

    public function editCpQuery(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'id' => 'required|exists:channel_partners,id',
            'cp_name' => 'required|string|max:255',
            'mobile' => 'required|string|max:15',
            'role_id' => 'required|exists:channel_partner_roles,id',
            'state' => 'required|string|in:' . implode(',', $this->getStates()),
            'city' => 'required|string|in:' . implode(',', $this->getCities()),
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        try {
            $cp = ChannelPartner::findOrFail($request->input('id'));
            $cp->cp_name = $request->input('cp_name');
            $cp->contact_person = $request->input('contact_person');
            $cp->email = $request->input('cp_email');
            $cp->phone_number = $request->input('mobile');
            $cp->full_address = $request->input('full_address');
            $cp->city = $request->input('city');
            $cp->state = $request->input('state');
            $cp->zip_code = $request->input('pin_code');
            $cp->cp_role = $request->input('role_id');
            $cp->save();

            return redirect()->route('edit_cp', ['id' => $cp->id])->with('success', 'Channel Partner updated successfully.');
        } catch (Exception $e) {
            Log::error('Error updating Channel Partner: ' . $e->getMessage());
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function deleteCp($id)
    {
        try {
            $cp = ChannelPartner::findOrFail($id);

            $updateData = ['role_id' => 3, 'cp_id' => null];
            if (\Schema::hasColumn('users', 'cp_permissions')) {
                $updateData['cp_permissions'] = null;
            }
            User::where('cp_id', $cp->id)->update($updateData);

            $relatedTables = ['cp_orders', 'cp_product_inventories', 'cp_product_inventory_transactions', 'cp_wallets', 'cp_wallet_transactions'];
            foreach ($relatedTables as $table) {
                if (\Schema::hasTable($table)) {
                    \DB::table($table)->where('cp_id', $cp->id)->delete();
                }
            }

            $cp->delete();

            return response()->json(['success' => true, 'message' => 'Channel Partner deleted successfully.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Failed to delete: ' . $e->getMessage()], 500);
        }
    }

    public function toggleCpStatus($id)
    {
        $cp = ChannelPartner::findOrFail($id);
        $cp->is_active = !$cp->is_active;
        $cp->save();

        return redirect()->route('cpList')->with('success', $cp->cp_name . ' is now ' . ($cp->is_active ? 'Active' : 'Inactive'));
    }

    public function manageCpPermissions()
    {
        $cpUsers = User::whereHas('role', fn($q) => $q->where('name', 'channel_partner'))->get();
        return view('Admin.cpSetting.cpPermissions', compact('cpUsers'));
    }

    public function updateCpPermissions(Request $request, $id)
    {
        $user = User::findOrFail($id);
        if (\Schema::hasColumn('users', 'cp_permissions')) {
            $user->cp_permissions = $request->input('permissions', []);
            $user->save();
        }

        return redirect()->route('manageCpPermissions')->with('success', 'Permissions updated for ' . $user->name);
    }

    public function cpInterestList()
    {
        $interests = CpInterest::orderBy('created_at', 'desc')->get();
        try { \App\Models\AdminLastSeen::markSeen(auth()->id(), 'cp_interest'); } catch (\Exception $e) {}
        return view('Admin.cpSetting.cpInterestList', compact('interests'));
    }

    public function approveCpInterest($id)
    {
        try {
            $interest = CpInterest::findOrFail($id);

            $cpRole = ChannelPartnerRole::first();
            if (!$cpRole) {
                $cpRole = ChannelPartnerRole::create(['role_name' => 'Dealer']);
            }

            $existingCp = ChannelPartner::where('email', $interest->email)
                ->orWhere('phone_number', $interest->mobile)
                ->first();
            if ($existingCp) {
                $cp = $existingCp;
            } else {
                $cp = new ChannelPartner();
                $cp->cp_name = $interest->company_name;
                $cp->contact_person = $interest->contact_person;
                $cp->email = $interest->email;
                $cp->phone_number = $interest->mobile;
                $cp->full_address = $interest->city . ', ' . $interest->state;
                $cp->city = $interest->city;
                $cp->state = $interest->state;
                $cp->zip_code = $interest->pin_code ?? '000000';
                $cp->cp_role = $cpRole->id;
                $cp->is_active = 1;
                $cp->active_status = 1;
                $cp->save();
            }

            if ($interest->user_id) {
                $user = User::find($interest->user_id);
                if ($user) {
                    $user->role_id = 4;
                    $user->cp_id = $cp->id;
                    $user->cp_permissions = ['new_request', 'view_requests', 'product_pricing', 'view_inventory'];
                    $user->save();
                }
            }

            $interest->status = 'approved';
            $interest->save();

            return redirect()->route('cpInterestList')->with('success', $interest->company_name . ' approved and added as Channel Partner.');
        } catch (\Exception $e) {
            return redirect()->route('cpInterestList')->with('error', 'Error: ' . $e->getMessage());
        }
    }

    public function rejectCpInterest($id)
    {
        $interest = CpInterest::findOrFail($id);
        $interest->status = 'rejected';
        $interest->save();

        return redirect()->route('cpInterestList')->with('success', $interest->company_name . ' rejected.');
    }

    public function deleteCpInterest($id)
    {
        $interest = CpInterest::findOrFail($id);
        $name = $interest->company_name;
        $interest->delete();

        return redirect()->route('cpInterestList')->with('success', $name . ' deleted.');
    }

    public function deleteAllCpInterests()
    {
        $count = CpInterest::count();
        CpInterest::truncate();

        return redirect()->route('cpInterestList')->with('success', $count . ' interest requests deleted.');
    }

    public function manageSecondaryAdmins()
    {
        abort_unless(auth()->user()->role?->name === 'master_admin', 403);
        $secondaryAdmins = User::where('role_id', 2)->with('role')->get();
        return view('Admin.userSetting.manageSecondaryAdmins', compact('secondaryAdmins'));
    }

    public function addSecondaryAdmin(Request $request)
    {
        abort_unless(auth()->user()->role?->name === 'master_admin', 403);
        $request->validate(['email' => 'required|email|exists:users,email']);
        $user = User::where('email', $request->email)->first();

        if ($user->role_id == 1) {
            return back()->with('error', 'Cannot demote the master admin.');
        }
        if ($user->role_id == 2) {
            return back()->with('error', 'This user is already a secondary admin.');
        }

        $user->role_id = 2;
        $user->admin_permissions = [];
        $user->save();

        return back()->with('success', "{$user->name} has been added as a secondary admin.");
    }

    public function updateSecondaryAdminPermissions(Request $request, $id)
    {
        $user = User::where('id', $id)->where('role_id', 2)->firstOrFail();
        $user->admin_permissions = $request->input('permissions', []);
        $user->save();
        return back()->with('success', 'Permissions updated for ' . $user->name . '.');
    }

    public function removeSecondaryAdmin($id)
    {
        $user = User::where('id', $id)->where('role_id', 2)->firstOrFail();
        $user->role_id = 3;
        $user->admin_permissions = null;
        $user->save();
        return back()->with('success', "{$user->name} has been removed from secondary admin.");
    }

    public function ecommerceCustomers()
    {
        abort_unless(auth()->user()->hasAdminPermission('users'), 403);
        $users = User::with('role')
            ->whereNotIn('role_id', [1])
            ->withCount([
                'customerOrders',
                'customerOrders as pending_orders_count' => fn($q) => $q->whereNotIn('status', ['delivered', 'cancelled']),
                'customerOrders as delivered_orders_count' => fn($q) => $q->where('status', 'delivered'),
            ])
            ->latest()
            ->get();
        try { \App\Models\AdminLastSeen::markSeen(auth()->id(), 'users'); } catch (\Exception $e) {}
        return view('Admin.userSetting.ecommerceCustomers', compact('users'));
    }

    public function toggleUserStatus($id)
    {
        $user = User::findOrFail($id);
        $user->is_active = $user->is_active ? 0 : 1;
        $user->save();
        return response()->json(['success' => true, 'is_active' => $user->is_active]);
    }

    public function deleteEcommerceCustomer($id)
    {
        abort_unless(auth()->user()->hasAdminPermission('users.delete'), 403);
        $user = User::findOrFail($id);
        $user->customerOrders()->each(function ($order) {
            $order->items()->delete();
            if ($order->payment_screenshot) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($order->payment_screenshot);
            }
            $order->delete();
        });
        $user->delete();
        return redirect()->route('ecommerceCustomers')->with('success', 'Customer "' . $user->name . '" and all their orders deleted successfully.');
    }

    public function adminUserOrders($id)
    {
        $user = User::findOrFail($id);
        $orders = \App\Models\CustomerOrder::where('user_id', $id)->latest()->get();
        return view('Admin.userSetting.userOrderHistory', compact('user', 'orders'));
    }

    public function getStates()
    {
        $states = [
            'Andhra Pradesh',
            'Arunachal Pradesh',
            'Assam',
            'Bihar',
            'Chhattisgarh',
            'Goa',
            'Gujarat',
            'Haryana',
            'Himachal Pradesh',
            'Jharkhand',
            'Karnataka',
            'Kerala',
            'Madhya Pradesh',
            'Maharashtra',
            'Manipur',
            'Meghalaya',
            'Mizoram',
            'Nagaland',
            'Odisha',
            'Punjab',
            'Rajasthan',
            'Sikkim',
            'Tamil Nadu',
            'Telangana',
            'Tripura',
            'Uttar Pradesh',
            'Uttarakhand',
            'West Bengal',
            'Andaman and Nicobar Islands',
            'Chandigarh',
            'Dadra and Nagar Haveli and Daman and Diu',
            'Delhi',
            'Jammu and Kashmir',
            'Ladakh',
            'Lakshadweep',
            'Puducherry'
        ];
        return $states;
    }

    public function getCities()
    {
        $cities = [
            'Ajmer',
            'Kota',
            'Ganganagar',
            'Alwar',
            'Udaipur',
            'Bikaner',
            'Jodhpur',
            'Bhilwara',
            'Sikar',
            'Tonk',
            'Chittorgarh',
            'Barmer',
            'Jaisalmer',
            'Jalor',
            'Sawai Madhopur',
            'Banswara',
            'Dungarpur',
            'Pratapgarh',
            'Rajsamand',
            'Hanumangarh',
            'Dausa',
            'Bharatpur',
            'Sri Ganganagar',
            'Nagaur',
            'Kishangarh',
            'Phalodi',
            'Mount Abu',
            'New Delhi',
            'Ghaziabad',
            'Noida',
            'Mumbai',
            'Delhi',
            'Bangalore',
            'Hyderabad',
            'Ahmedabad',
            'Chennai',
            'Kolkata',
            'Surat',
            'Pune',
            'Jaipur'
        ];
        return $cities;
    }
}
