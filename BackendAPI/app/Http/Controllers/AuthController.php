<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Mail\OtpMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Start the direct registration process (manual, without OTP)
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'bio' => 'nullable|string',
            'job_title' => 'nullable|string',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'bio' => $validated['bio'] ?? null,
            'job_title' => $validated['job_title'] ?? null,
        ]);

        // Auto-login the user
        Auth::login($user);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'user' => $user,
            'token' => $token,
        ], 201);
    }

    /**
     * Authenticate a user and return a Sanctum token
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (!Auth::attempt($validated)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid credentials'],
            ]);
        }

        $user = $request->user();
        $this->appendUserStats($user);
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'user' => $user,
            'token' => $token,
        ]);
    }

    /**
     * Log out the user and delete current access token
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully']);
    }

    /**
     * Get the authenticated user's profile with stats
     * 
     * @param Request $request
     * @return User
     */
    public function me(Request $request)
    {
        $user = $request->user();
        $this->appendUserStats($user);
        return $user;
    }

    protected function appendUserStats($user)
    {
        $user->loadCount(['profileViews']);

        // Manual reliable count for union relationship
        $sentCount = $user->sentFriendRequests()->where('status', 'accepted')->count();
        $receivedCount = $user->receivedFriendRequests()->where('status', 'accepted')->count();
        $user->friends_count = $sentCount + $receivedCount;

        // Fix: Use getFriendIds() to get IDs, then fetch User avatars
        $friendIds = $user->getFriendIds();
        $user->followers_sample = User::whereIn('id', $friendIds)
            ->inRandomOrder()
            ->limit(3)
            ->get(['avatar'])
            ->map(function ($u) {
                return $u->avatar;
            });

        return $user;
    }

    /**
     * Send OTP to user's email for verification
     */
    public function sendOtp(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'username' => 'required|string|max:255|unique:users',
            'password' => 'required|string|min:8',
        ]);

        // Generate 6-digit OTP
        $otp = random_int(100000, 999999);

        // Log OTP for development
        Log::info("OTP for {$validated['email']}: {$otp}");

        Log::info("Attempting to send OTP email to: {$validated['email']}");
        // Send OTP via email
        try {
            Mail::to($validated['email'])->send(new OtpMail($otp, $validated['name']));
            Log::info("OTP email sent successfully to: {$validated['email']}");
        } catch (\Exception $e) {
            Log::error('Failed to send OTP email: ' . $e->getMessage());
            // Continue anyway for development
        }

        // Store OTP in Cache for 10 minutes
        Cache::put('registration_otp_' . $validated['email'], $otp, now()->addMinutes(2));

        return response()->json([
            'message' => 'OTP sent to your email',
            'email' => $validated['email'],
            'otp' => $otp, // Keep for demo/frontend local verification
            'user_data' => $validated,
        ]);
    }

    /**
     * Complete user registration after OTP verification
     * Frontend verifies OTP locally, this just creates the user
     */
    public function completeRegistration(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'username' => 'required|string|max:255|unique:users',
            'password' => 'required|string|min:8',
            'job_title' => 'nullable|string|max:255',
            'bio' => 'nullable|string|max:500',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048', // 2MB max
            'otp' => 'required' 
        ]);
        
        // Verify OTP from Cache
        $storedOtp = Cache::get('registration_otp_' . $validated['email']);
        
        if (!$storedOtp || $storedOtp != $validated['otp']) {
            throw ValidationException::withMessages([
                'otp' => ['The provided OTP is invalid or has expired.'],
            ]);
        }
        
        // Clear OTP from Cache
        Cache::forget('registration_otp_' . $validated['email']);

        // Handle avatar upload
        $avatarPath = null;
        if ($request->hasFile('avatar')) {
            $avatarPath = $request->file('avatar')->store('avatars', 'public');
        }

        // Create user
        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'job_title' => $validated['job_title'] ?? null,
            'bio' => $validated['bio'] ?? null,
            'avatar' => $avatarPath,
            'email_verified_at' => now(), // Mark email as verified since OTP was verified
        ]);

        // Log in user
        Auth::login($user);
        $this->appendUserStats($user);

        // Create token
        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'message' => 'Registration completed successfully',
            'user' => $user,
            'token' => $token,
        ]);
    }

    /**
     * Resend the verification OTP to the user's email
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function resendOtp(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'name' => 'required|string',
        ]);

        // Generate new OTP
        $otp = random_int(100000, 999999);

        Log::info("Resent OTP for {$validated['email']}: {$otp}");

        Log::info("Attempting to resend OTP email to: {$validated['email']}");
        // Send email
        try {
            Mail::to($validated['email'])->send(new OtpMail($otp, $validated['name']));
            Log::info("OTP email resent successfully to: {$validated['email']}");
        } catch (\Exception $e) {
            Log::error('Failed to resend OTP: ' . $e->getMessage());
        }

        // Update Cache with new OTP
        Cache::put('registration_otp_' . $validated['email'], $otp, now()->addMinutes(2));

        return response()->json([
            'message' => 'OTP resent to your email',
            'otp' => $otp,
        ]);
    }
    /**
     * Send a password reset OTP to a registered user
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendResetOtp(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|exists:users,email'
        ]);

        $otp = random_int(100000, 999999);

        // In production: Cache::put('password_reset_' . $validated['email'], $otp, 600);
        // For this demo, we'll return it or just log it. 
        // We should send it via email.

        $user = User::where('email', $validated['email'])->first();

        Log::info("Attempting to send password reset OTP email to: {$user->email}");
        try {
            Mail::to($user->email)->send(new OtpMail($otp, $user->name));
            Log::info("Password reset OTP email sent successfully to: {$user->email}");
        } catch (\Exception $e) {
            Log::error('Failed to send reset OTP: ' . $e->getMessage());
        }

        // Store Reset OTP in Cache for 10 minutes
        Cache::put('password_reset_otp_' . $validated['email'], $otp, now()->addMinutes(2));

        return response()->json([
            'message' => 'OTP sent to email',
            'otp' => $otp // For demo purposes/frontend storage
        ]);
    }

    /**
     * Reset the user's password after verifying the OTP
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function resetPassword(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|exists:users,email',
            'password' => 'required|confirmed|min:8',
            'otp' => 'required' // Now mandatory for security
        ]);

        // Verify OTP from Cache
        $storedOtp = Cache::get('password_reset_otp_' . $validated['email']);

        if (!$storedOtp || $storedOtp != $validated['otp']) {
            throw ValidationException::withMessages([
                'otp' => ['The provided OTP is invalid or has expired.'],
            ]);
        }

        // OTP is valid, clear it from Cache
        Cache::forget('password_reset_otp_' . $validated['email']);

        $user = User::where('email', $validated['email'])->first();
        $user->password = Hash::make($validated['password']);
        $user->save();

        return response()->json(['message' => 'Password reset successfully']);
    }
}
