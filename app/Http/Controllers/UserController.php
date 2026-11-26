<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\ValidateOtpRequest;
use App\Mail\SendMessage;
use App\Models\User;
use App\Models\Role;
use Brick\Math\BigInteger;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Seshac\Otp\Otp;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */

    // ADMIN: daftar pengguna (pencarian + pagination)
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $user = User::with(['role', 'wallet'])
            ->when($q != '', fn ($query) => $query->where(fn ($w) => $w->where('nama', 'ilike', "%{$q}%")->orWhere('email', 'ilike', "%{$q}%")))
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();
        $roles = Role::orderBy('role_id')->get();

        return view('admin.user', compact('user', 'q', 'roles'));
    }

    public function login()
    {
        return view('auth.login');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function LoginStore(LoginRequest $request)
    {
        $payload = $request->validated();
        $user = User::where('email', $payload['email'])->first();

        if (!$user || !Hash::check($payload['password'], $user->password_hash)) {
            return redirect()->back()->withInput($request->only('email'))->with('error', 'Email atau kata sandi salah.');
        }

        if ($user->status_akun !== 'AKTIF') {
            return redirect()->back()->with('error', 'Akun Anda sedang ditangguhkan. Hubungi CS Sirkula.');
        }

        if ($user->email_verified_at == null) {
            $this->sendOtpVerification($user->user_id);
            return redirect()->route('otp', ['id' => $user->user_id])->with('warning', 'Silakan verifikasi email Anda terlebih dahulu.');
        }

        Auth::login($user, $request->boolean('remember'));
        request()->session()->regenerate();
        return redirect()->route($user->homeRoute())->with('success', 'Selamat datang di SIRKULA!');
    }

    public function logout()
    {

        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
        return redirect('login');
    }

    public function generateOtp(string $identifier)
    {
        $result = Otp::setValidity(30)->setLength(6)->setMaximumOtpsAllowed(10)
            ->setOnlyDigits(true)->setUseSameToken(false)->generate($identifier);

        \Seshac\Otp\Models\Otp::where('identifier', $identifier)->update(['no_times_attempted' => 0]);
        return $result;
    }

    public function sendOtpVerification(int $userid)
    {
        $user = User::find($userid);
        if (!$user) {
            return redirect()->back()->with('error', 'User not found');
        }
        if ($user->email_verified_at != null) {
            return redirect()->back()->with('warning', 'Email already verified');
        }

        $token = $this->generateOtp($user->email);
        if (!$token->status) {
            return redirect()->back()->with('error', $token->message);
        }
        try {
            Mail::to($user->email)->send(
                new SendMessage($token->token, url('/otp/' . $user->user_id))
            );
        } catch (\Throwable $e) {
            report($e);
            return redirect('/otp/' . $user->user_id)
                ->with('error', 'Email OTP gagal dikirim. Tunggu beberapa detik lalu klik "Kirim Ulang OTP".');
        }
    }

    public function resendOtp(int $userid)
    {

        if ($response = $this->sendOtpVerification($userid)) {
            return $response;
        }
        return redirect()->back()->with('success', 'OTP sent successfully');
    }

    public function verifyOtp($identifier, $token)
    {
        $verify = Otp::setAllowedAttempts(10) // number of times they can allow to attempt with wrong token
            ->validate($identifier, $token);
        return $verify;
    }

    public function checkOtp(array $payload, int $userid)
    {
      
        $otp = implode('', $payload);

        $user = User::find($userid);
        if (!$user) {
            return redirect()->back()->with('error', 'User not found');
        }

        $verify = $this->verifyOtp($user->email, $otp);
        if ($verify->status == false) {
            return redirect()->back()->with('error', 'OTP is not valid, please try again');
        }

        $user->email_verified_at = Carbon::now();
        $user->save();
        Auth::login($user);
        request()->session()->regenerate();
        return redirect()->route($user->homeRoute())->with('success', 'Akun berhasil diverifikasi!');
    }

    private function normalisasiWa(string $no): string
    {
        $no = preg_replace('/\D/', '', $no);
        if (str_starts_with($no, '62')) {
            $no = '0' . substr($no, 2);
        }
        return $no;
    }

    public function hideEmail($email)
    {
        $email = explode('@', $email);
        $email[0] = substr($email[0], 0, 3) . '****';
        return implode('@', $email);
    }

    public function viewOtp(int $userid)
    {
        $user = User::find($userid);
        if (!$user) {
            return redirect()->back()->with(key: 'error', value: 'User not found');
        }
        if ($user->email_verified_at != null) {
            return redirect()->back()->with(key: 'warning', value: 'Email already verified');
        }
        $email = $this->hideEmail($user->email);
        return view('auth.otp', data: [
            'email' => $email,
            'id' => $userid
        ]);
    }

    public function validateOtp(ValidateOtpRequest $request)
    {
        $payload = $request->validated();
        $userid = request()->route('id');
        return $this->checkOtp($payload, $userid);
    }

    public function register()
    {
        return view('auth.register');
    }

    public function storeRegister(RegisterRequest $request)
    {
        $payload = $request->validated();
        $user = User::create([
            'nama' => $payload['nama'],
            'email' => $payload['email'],
            'no_whatsapp' => $this->normalisasiWa($payload['no_whatsapp']),
            'kota' => $payload['kota'],
            'password_hash' => $payload['password'],   // di-hash otomatis oleh cast 'hashed'
            'role_id' => Role::where('kode', 'USER')->value('role_id'),   // pendaftar baru selalu Role 2 (USER)
        ]);
        if ($response = $this->sendOtpVerification($user->user_id)) {
            return $response;
        }
        return redirect('/otp/' . $user->user_id)->with('success', 'Akun dibuat. Cek email Anda untuk kode OTP verifikasi.');
    }

    // ADMIN: ubah role / status akun
    public function update(Request $request, $id)
    {
        $payload = $request->validate([
            'role_id' => 'required|integer|exists:roles,role_id',
            'status_akun' => 'required|in:AKTIF,SUSPEND,NONAKTIF',
        ]);

        $adminId = Role::where('kode', 'ADMIN')->value('role_id');
        if ((int) $id === (int) Auth::id() && ((int) $payload['role_id'] !== (int) $adminId || $payload['status_akun'] !== 'AKTIF')) {
            return back()->with('error', 'Anda tidak dapat menurunkan / menonaktifkan akun yang sedang dipakai.');
        }

        User::findOrFail($id)->update($payload);

        return redirect()->route('admin.user.index')->with('success', 'Perubahan berhasil disimpan');
    }
}
