<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller {
    public function login(Request $request) {
        $request->validate(['login'=>'required','password'=>'required']);
        $field = filter_var($request->login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        if (!Auth::attempt([$field=>$request->login,'password'=>$request->password])) {
            return response()->json(['message'=>'Invalid credentials.'], 401);
        }
        $user  = auth()->user();
        if (!$user->is_active) return response()->json(['message'=>'Account inactive.'], 403);
        $token = $user->createToken('api')->plainTextToken;
        return response()->json(['token'=>$token,'token_type'=>'Bearer','user'=>['id'=>$user->id,'name'=>$user->name,'email'=>$user->email,'roles'=>$user->getRoleNames()]]);
    }
    public function logout(Request $request) {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message'=>'Logged out.']);
    }
    public function me(Request $request) {
        $user = $request->user();
        return response()->json(['id'=>$user->id,'name'=>$user->name,'email'=>$user->email,'phone'=>$user->phone,'school_id'=>$user->school_id,'roles'=>$user->getRoleNames(),'permissions'=>$user->getAllPermissions()->pluck('name')]);
    }
}
