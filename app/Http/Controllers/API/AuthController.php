<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * ارسال کد ورود
     */
    public function sendCode(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone' => ['required', 'string', 'regex:/^09\d{9}$/'],
        ], [
            'phone.required' => 'وارد کردن شماره موبایل الزامی است.',
            'phone.string' => 'شماره موبایل باید متن باشد.',
            'phone.regex' => 'شماره موبایل باید با 09 شروع شود و ۱۱ رقم داشته باشد.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'شماره موبایل معتبر نیست.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = User::where('phone', $request->phone)->first();

        if (! $user) {
            $user = new User();
            $user->phone = $request->phone;
            $user->save();
        }

        $user = User::where('phone', $request->phone)->first();

        // تولید کد ۴ رقمی
        $code = (string) random_int(1000, 9999);

        $user->code = $code;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'کد ورود با موفقیت ایجاد شد.',
            'phone' => $user->phone,
            'code' => $code,
        ]);
    }

    /**
     * تأیید کد ورود
     */
    public function verifyCode(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone' => ['required', 'string', 'regex:/^09\d{9}$/'],
            'code' => ['required', 'digits:4'],
        ], [
            'phone.required' => 'وارد کردن شماره موبایل الزامی است.',
            'phone.regex' => 'شماره موبایل معتبر نیست.',
            'code.required' => 'وارد کردن کد تأیید الزامی است.',
            'code.digits' => 'کد تأیید باید ۴ رقم باشد.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'اطلاعات واردشده معتبر نیست.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = User::where('phone', $request->phone)->first();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'کاربری با این شماره موبایل پیدا نشد.',
            ], 404);
        }

        if (! $user->code || $user->code !== $request->code) {
            return response()->json([
                'success' => false,
                'message' => 'کد تأیید اشتباه است.',
            ], 422);
        }

        // پاک کردن کد پس از تأیید موفق
        $user->code = null;
        $user->save();

        // ایجاد توکن Passport
        $token = $user->createToken('MANA')->accessToken;

        return response()->json([
            'success' => true,
            'message' => 'ورود با موفقیت انجام شد.',
            'user' => $user,
            'token' => $token,
        ]);
    }

    public function logout(Request $request)
    {
        $user = $request->user();

        if (! $user || ! $user->token()) {
            return response()->json([
                'success' => false,
                'message' => 'کاربر احراز هویت نشده است.',
            ], 401);
        }

        $user->token()->revoke();

        return response()->json([
            'success' => true,
            'message' => 'با موفقیت خارج شدید.',
        ]);
    }

    public function user(Request $request)
    {
        return response()->json([
            'success' => true,
            'user' => $request->user(),
        ]);
    }
}