<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginUserRequest;
use App\Http\Requests\Api\RegisterUserRequest;
use App\Models\User;
use App\Traits\ApiResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use PHPOpenSourceSaver\JWTAuth\JWTGuard;

class AuthController extends Controller
{
    // Gives this controller the ok(), success() and error() response helpers
    use ApiResponses;

    // User Registration: creates the account and Logs the user in immediately
    public function register(RegisterUserRequest $request): JsonResponse
    {
        $validated = $request->validated();

        // Create the user. The password is hashed (bcrypt) before it is stored.
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        // Generate a JWT for the new user using the 'api' guard
        $token = $this->jwtGuard()->login($user);

        return $this->ok('Registered successfully', $this->formatToken($token));
    }

    // Login: checks the credentials and returns a token when they are correct
    public function login(LoginUserRequest $request): JsonResponse
    {
        $credentials = $request->validated();

        // attempt() returns false when the email or password is wrong
        $token = $this->jwtGuard()->attempt($credentials);

        if ($token === false) {
            return $this->error('Invalid credentials', 401);
        }

        return $this->ok('Login successful', $this->formatToken($token));
    }

    public function me(): JsonResponse
    {
        return $this->ok('User retrieved', Auth::guard('api')->user());
    }

    /**
     * This maps the raw token string to access_token, defines its authentication
     * standard as a bearer token, and dynamically calculates its lifespan (expires_in)
     * by fetching the API's configured Time-To-Live (TTL) in minutes and multiplying it
     * by 60 to convert it into seconds. This structured format comlies with standard
     * OAuth 2.0 specifications, allowing frontend applications or mobile clients to 
     * easily read the token, know how to attach it to future API request hearders, and
     * track exactly whe it will expire.
     */
    protected function formatToken(string $token): array
    {
        return [
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => $this->jwtGuard()->getTTL() * 60,
        ];
    }

    private function jwtGuard(): JWTGuard
    {
        /** @var JWTGuard $guard */
        $guard = Auth::guard('api');

        return $guard;
    }

    // Revoking Authentication Tokens (invalidating/blacklisting):
    // refresh() blacklists the current token and returns a brand-new one
    public function refresh(): JsonResponse
    {
        return $this->ok('Token refreshed', $this->formatToken($this->jwtGuard()->refresh()));
    }

    // Logout: blacklists the current token so it can never be used again
    public function logout(): JsonResponse
    {
        $this->jwtGuard()->logout();

        return $this->ok('Successfully logged out', null);
    }
}
